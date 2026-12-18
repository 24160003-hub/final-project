<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Rating;
use App\Models\ServiceProvider;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerRatingController extends Controller
{
    private const TARGETS = ['station', 'service_provider', 'car', 'platform'];

    public function index(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $filters = $request->validate([
            'target_type' => ['sometimes', Rule::in(self::TARGETS)],
            'target_id' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        if (isset($filters['target_id']) && ! isset($filters['target_type'])) {
            return response()->json(['message' => 'حدد نوع العنصر مع معرّفه.'], 422);
        }

        $query = Rating::query()->with($this->ratingRelations());
        $isTargetListing = isset($filters['target_type']);

        if ($isTargetListing) {
            $type = $filters['target_type'];
            if ($type === 'platform') {
                if (isset($filters['target_id'])) {
                    return response()->json(['message' => 'تقييم المنصة لا يحتاج إلى معرّف هدف.'], 422);
                }
                $query->platform();
            } else {
                if (! isset($filters['target_id'])) {
                    return response()->json(['message' => 'معرّف العنصر مطلوب لعرض تقييماته.'], 422);
                }
                if (! $this->targetIsPublic($type, (int) $filters['target_id'])) {
                    return response()->json(['message' => 'العنصر غير موجود أو غير معتمد للعرض.'], 404);
                }
                $this->applyTarget($query, $type, (int) $filters['target_id']);
            }
        } else {
            $query->where('customer_id', $customer->user_id);
        }

        $summaryQuery = clone $query;
        $summary = [
            'count' => (clone $summaryQuery)->count(),
            'average_stars' => ($average = (clone $summaryQuery)->avg('number_of_stars')) === null
                ? null
                : round((float) $average, 2),
        ];

        $ratings = $query
            ->orderByDesc('rating_date')
            ->orderByDesc('rating_id')
            ->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'scope' => $isTargetListing ? 'target' : 'mine',
            'summary' => $summary,
            'data' => $ratings,
        ]);
    }

    /** Store a new rating, or update the customer's existing rating for that target. */
    public function store(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $data = $request->validate([
            'target_type' => ['required', Rule::in(self::TARGETS)],
            'target_id' => ['sometimes', 'integer', 'min:1'],
            'number_of_stars' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $type = $data['target_type'];
        if ($type === 'platform') {
            if (isset($data['target_id'])) {
                return response()->json(['message' => 'تقييم المنصة لا يحتاج إلى معرّف هدف.'], 422);
            }
        } elseif (! isset($data['target_id'])) {
            return response()->json(['message' => 'معرّف العنصر مطلوب لهذا النوع من التقييم.'], 422);
        } elseif (! $this->targetIsPublic($type, (int) $data['target_id'])) {
            return response()->json(['message' => 'العنصر غير موجود أو غير معتمد للعرض.'], 404);
        }

        [$rating, $created] = DB::transaction(function () use ($customer, $data, $type) {
            Customer::query()->where('user_id', $customer->user_id)->lockForUpdate()->firstOrFail();

            $query = Rating::query()->where('customer_id', $customer->user_id);
            if ($type === 'platform') {
                $query->platform();
            } else {
                $query->whereRaw('LOWER(TRIM(rating_type)) = ?', [$type]);
            }
            $this->applyTarget($query, $type, isset($data['target_id']) ? (int) $data['target_id'] : null);

            $rating = $query->first();
            $created = $rating === null;
            $rating ??= new Rating();

            $rating->rating_type = $type;
            $rating->number_of_stars = $data['number_of_stars'];
            $rating->rating_date = now()->toDateString();
            $rating->comment = $data['comment'];
            $rating->customer_id = $customer->user_id;
            $rating->car_id = $type === 'car' ? $data['target_id'] : null;
            $rating->service_provider_id = $type === 'service_provider' ? $data['target_id'] : null;
            $rating->station_id = $type === 'station' ? $data['target_id'] : null;
            $rating->save();

            return [$rating, $created];
        });

        $rating->load($this->ratingRelations());

        return response()->json([
            'message' => $created ? 'تم إرسال التقييم.' : 'تم تحديث تقييمك السابق.',
            'created' => $created,
            'data' => $rating,
        ], $created ? 201 : 200);
    }

    public function update(Request $request, int $rating): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $data = $request->validate([
            'number_of_stars' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $record = Rating::query()
            ->where('customer_id', $customer->user_id)
            ->findOrFail($rating);
        $record->number_of_stars = $data['number_of_stars'];
        $record->comment = $data['comment'];
        $record->rating_date = now()->toDateString();
        $record->save();

        return response()->json([
            'message' => 'تم تحديث التقييم.',
            'data' => $record->load($this->ratingRelations()),
        ]);
    }

    private function targetIsPublic(string $type, int $id): bool
    {
        return match ($type) {
            'station' => Station::query()->where('station_id', $id)->where('review_status', 'approved')->exists(),
            'car' => Car::query()->where('car_id', $id)->exists(),
            'service_provider' => ServiceProvider::query()
                ->where('user_id', $id)
                ->where('service_provider_status', 'active')
                ->whereHas('verifiedUser', fn ($query) => $query->where('request_status', 'approved'))
                ->exists(),
            default => false,
        };
    }

    private function applyTarget($query, string $type, ?int $id): void
    {
        if ($type === 'platform') {
            $query->platform();
            return;
        }

        $column = match ($type) {
            'station' => 'station_id',
            'car' => 'car_id',
            'service_provider' => 'service_provider_id',
        };

        $query->where($column, $id);
    }

    private function ratingRelations(): array
    {
        return [
            'customer.user:id,name',
            'station:station_id,station_name,address',
            'serviceProvider:user_id,service_provider_status,service_type',
            'serviceProvider.verifiedUser.user:id,name',
            'car:car_id,model_id,price,dealer_id',
            'car.carModel:model_id,model_name,manufacturer_id',
            'car.carModel.manufacturer:manufacturer_id,manufacturer_name',
            'car.carDealer:user_id',
            'car.carDealer.verifiedUser.user:id,name',
        ];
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
}
