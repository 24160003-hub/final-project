<?php

namespace App\Http\Controllers\Api;

use App\Models\ChatRoom;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CarDealerChatController
{
    public function index(Request $request)
    {
        $rooms = $this->dealerRooms($request)
            ->with(['customer.user'])
            ->orderByDesc('creation_date')
            ->orderByDesc('room_id')
            ->get();

        $data = $rooms->map(function (ChatRoom $room): array {
            $latest = $room->conversations()
                ->orderByDesc('date_time')
                ->orderByDesc('conversation_id')
                ->first();
            $customer = $room->customer?->user;

            return [
                'id' => $room->room_id,
                'customer' => [
                    'name' => $customer?->name ?? 'عميل',
                    'email' => $customer?->email,
                ],
                'last_message' => $latest?->content ?? '',
                'updated_at' => $latest?->date_time?->toIso8601String()
                    ?? $room->creation_date?->toDateString(),
                'last_sender_type' => $latest?->sender_type,
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function show(Request $request, int $roomId)
    {
        $room = $this->dealerRooms($request)
            ->with(['customer.user'])
            ->findOrFail($roomId);

        return response()->json(['data' => $this->serializeRoom($room)]);
    }

    public function send(Request $request, int $roomId)
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:4000'],
        ], [
            'content.required' => 'اكتب نص الرسالة أولًا.',
            'content.max' => 'يجب ألا تتجاوز الرسالة 4000 حرف.',
        ]);

        $room = $this->dealerRooms($request)->findOrFail($roomId);
        $message = DB::transaction(fn () => $room->conversations()->create([
            'date_time' => now(),
            'status' => 'sent',
            'content' => trim($validated['content']),
            'sender_type' => 'car_dealer',
        ]));

        return response()->json([
            'message' => 'تم إرسال الرسالة.',
            'data' => $this->serializeMessage($message, $room),
        ], 201);
    }

    private function dealerRooms(Request $request)
    {
        return ChatRoom::query()->where('dealer_id', $request->user()->id);
    }

    private function serializeRoom(ChatRoom $room): array
    {
        $customer = $room->customer?->user;

        return [
            'id' => $room->room_id,
            'customer' => [
                'name' => $customer?->name ?? 'عميل',
                'email' => $customer?->email,
            ],
            'messages' => $room->conversations()
                ->orderBy('date_time')
                ->orderBy('conversation_id')
                ->get()
                ->map(fn (Conversation $message) => $this->serializeMessage($message, $room))
                ->values(),
        ];
    }

    private function serializeMessage(Conversation $message, ChatRoom $room): array
    {
        $fromDealer = ($message->sender_type ?? '') === 'car_dealer';
        return [
            'id' => $message->conversation_id,
            'content' => $message->content,
            'date_time' => $message->date_time?->toIso8601String(),
            'sender_type' => $message->sender_type ?? 'unknown',
            'sender_id' => $fromDealer ? (int) $room->dealer_id : (int) $room->customer_id,
            'status' => $message->status,
        ];
    }
}
