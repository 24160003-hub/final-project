<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\CarDealer;
use App\Models\ChatRoom;
use App\Models\Conversation;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        $rooms = ChatRoom::query()
            ->where('customer_id', $customer->user_id)
            ->with([
                'carDealer:user_id',
                'carDealer.verifiedUser.user:id,name,phone',
            ])
            ->withCount('conversations')
            ->withMax('conversations', 'date_time')
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters) {
                $term = trim($filters['q']);
                $query->whereHas('carDealer.verifiedUser.user', fn ($userQuery) => $userQuery
                    ->where('name', 'like', "%{$term}%"));
            })
            ->orderByDesc('conversations_max_date_time')
            ->orderByDesc('room_id')
            ->paginate($filters['per_page'] ?? 20);

        $rooms->through(fn (ChatRoom $room) => $this->roomPayload($room));

        return response()->json($rooms);
    }

    public function open(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $data = $request->validate([
            'dealer_id' => ['required', 'integer', 'exists:car_dealers,user_id'],
            'first_message' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $dealer = CarDealer::query()
            ->with('verifiedUser.user:id,name,phone,status')
            ->where('user_id', $data['dealer_id'])
            ->whereHas('verifiedUser', fn ($query) => $query->where('request_status', 'approved'))
            ->first();

        if (! $dealer || ! $dealer->verifiedUser?->user) {
            return response()->json(['message' => 'الوكيل غير موجود أو غير معتمد للتواصل.'], 404);
        }
        if ($dealer->verifiedUser->user->isSuspended()) {
            return response()->json(['message' => 'حساب الوكيل غير نشط.'], 409);
        }

        $firstMessage = trim((string) ($data['first_message'] ?? ''));
        [$room, $created] = DB::transaction(function () use ($customer, $data, $firstMessage) {
            Customer::query()->where('user_id', $customer->user_id)->lockForUpdate()->firstOrFail();

            $room = ChatRoom::query()
                ->where('customer_id', $customer->user_id)
                ->where('dealer_id', $data['dealer_id'])
                ->first();
            $created = $room === null;

            if ($created) {
                $room = ChatRoom::create([
                    'sender_type' => 'customer',
                    'creation_date' => now()->toDateString(),
                    'customer_id' => $customer->user_id,
                    'dealer_id' => $data['dealer_id'],
                ]);
            }

            if ($firstMessage !== '') {
                $room->conversations()->create([
                    'date_time' => now(),
                    'status' => 'sent_by_customer',
                    'content' => $firstMessage,
                ]);
            }

            return [$room, $created];
        });

        $room->load([
            'carDealer:user_id',
            'carDealer.verifiedUser.user:id,name,phone',
        ])->loadCount('conversations');

        return response()->json([
            'message' => $created ? 'تم فتح غرفة المحادثة.' : 'تم استرجاع غرفة المحادثة.',
            'created' => $created,
            'data' => $this->roomPayload($room),
        ], $created ? 201 : 200);
    }

    public function messages(Request $request, int $room): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $chatRoom = ChatRoom::query()
            ->where('customer_id', $customer->user_id)
            ->findOrFail($room);

        $messages = Conversation::query()
            ->where('room_id', $chatRoom->room_id)
            ->orderBy('date_time')
            ->orderBy('conversation_id')
            ->paginate(50);
        $messages->through(fn (Conversation $message) => $this->messagePayload($message, $chatRoom));

        return response()->json(['room_id' => $chatRoom->room_id, 'data' => $messages]);
    }

    public function send(Request $request, int $room): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $data = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
        ]);
        $content = trim($data['content']);
        if ($content === '') {
            return response()->json(['message' => 'اكتب محتوى الرسالة قبل الإرسال.'], 422);
        }

        $chatRoom = ChatRoom::query()
            ->where('customer_id', $customer->user_id)
            ->findOrFail($room);

        $message = $chatRoom->conversations()->create([
            'date_time' => now(),
            'status' => 'sent_by_customer',
            'content' => $content,
        ]);

        return response()->json([
            'message' => 'تم إرسال الرسالة.',
            'data' => $this->messagePayload($message, $chatRoom),
        ], 201);
    }

    private function customer(Request $request): Customer|JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== 'customer') {
            return response()->json(['message' => 'هذا المسار مخصص لحسابات العملاء.'], 403);
        }

        $customer = Customer::query()->find($user->id);
        if (! $customer) {
            return response()->json(['message' => 'ملف العميل غير موجود.'], 404);
        }
        if ($user->isSuspended()) {
            return response()->json(['message' => 'الحساب غير نشط.'], 403);
        }

        return $customer;
    }

    private function roomPayload(ChatRoom $room): array
    {
        // Avoid Eloquent's eager-load limit-per-parent window query. Some
        // supported MySQL/MariaDB configurations reject that generated query.
        $lastMessage = $room->conversations()
            ->orderByDesc('date_time')
            ->orderByDesc('conversation_id')
            ->first();

        return [
            'room_id' => $room->room_id,
            'dealer_id' => $room->dealer_id,
            'dealer_name' => $room->carDealer?->verifiedUser?->user?->name,
            'dealer_phone' => $room->carDealer?->verifiedUser?->user?->phone,
            'creation_date' => $room->creation_date?->toDateString(),
            'conversation_count' => $room->conversations_count ?? 0,
            'last_message' => $lastMessage ? $this->messagePayload($lastMessage, $room) : null,
        ];
    }

    private function messagePayload(Conversation $message, ChatRoom $room): array
    {
        $status = mb_strtolower(trim($message->status));
        $fromCustomer = in_array($status, ['sent_by_customer', 'customer', 'from_customer'], true);

        return [
            'conversation_id' => $message->conversation_id,
            'room_id' => $message->room_id,
            'content' => $message->content,
            'date_time' => $message->date_time?->toIso8601String(),
            'status' => $message->status,
            'sender_type' => $fromCustomer ? 'customer' : 'dealer',
            'sender_id' => $fromCustomer ? (int) $room->customer_id : (int) $room->dealer_id,
            'from_customer' => $fromCustomer,
        ];
    }
}
