<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Favorite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerFavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $favorites = Favorite::query()
            ->where('customer_id', $customer->user_id)
            ->with($this->favoriteRelations())
            ->orderByDesc('favorite_id')
            ->paginate(20);

        return response()->json($favorites);
    }

    public function store(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $data = $request->validate([
            'target_type' => ['required', 'string', 'max:100'],
            'target_id' => ['required', 'integer', 'min:1'],
        ]);

        $type = mb_strtolower(trim($data['target_type']));
        if (! in_array($type, ['car', 'station'], true)) {
            return response()->json([
                'message' => 'جدول المفضلة يدعم السيارات ومحطات الشحن فقط؛ لا توجد أعمدة للمرافق أو مزودي الخدمات.',
                'errors' => ['target_type' => ['القيم المدعومة: car أو station.']],
            ], 422);
        }

        $target = $type === 'car'
            ? DB::table('cars')->where('car_id', $data['target_id'])->exists()
            : DB::table('stations')->where('station_id', $data['target_id'])->where('review_status', 'approved')->exists();

        if (! $target) {
            return response()->json(['message' => 'العنصر غير موجود أو غير معتمد للعرض.'], 404);
        }

        $favorite = DB::transaction(function () use ($customer, $type, $data) {
            Customer::query()->where('user_id', $customer->user_id)->lockForUpdate()->firstOrFail();

            $targetColumn = $type === 'car' ? 'car_id' : 'station_id';
            $existing = Favorite::query()
                ->where('customer_id', $customer->user_id)
                ->where($targetColumn, $data['target_id'])
                ->first();

            if ($existing) {
                return [$existing, false];
            }

            $favorite = Favorite::create([
                'favorite_type' => $type,
                'date_added' => now()->toDateString(),
                'customer_id' => $customer->user_id,
                'car_id' => $type === 'car' ? $data['target_id'] : null,
                'station_id' => $type === 'station' ? $data['target_id'] : null,
            ]);

            return [$favorite, true];
        });

        [$favorite, $created] = $favorite;
        $favorite->load($this->favoriteRelations());

        return response()->json([
            'message' => $created ? 'تمت الإضافة إلى المفضلة.' : 'العنصر موجود مسبقاً في المفضلة.',
            'data' => $favorite,
        ], $created ? 201 : 200);
    }

    public function destroy(Request $request, int $favorite): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $record = Favorite::query()
            ->where('customer_id', $customer->user_id)
            ->findOrFail($favorite);
        $record->delete();

        return response()->json(['message' => 'تمت إزالة العنصر من المفضلة.']);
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

    private function favoriteRelations(): array
    {
        return [
            'car:car_id,model_id,price,car_status,description,dealer_id',
            'car.carModel:model_id,model_name,manufacturer_id,manufacturing_year,battery_capacity,charger_type',
            'car.carModel.manufacturer:manufacturer_id,manufacturer_name',
            'car.carDealer:user_id',
            'car.carDealer.verifiedUser:user_id',
            'car.carDealer.verifiedUser.user:id,name',
            'station:station_id,station_name,address,station_image,latitude,longitude,contact_number,opening_time,closing_time,station_status,owner_id',
            'station.chargers:station_id,charger_id,charger_capacity,charger_type,charger_status',
            'station.owner:user_id',
            'station.owner.verifiedUser:user_id',
            'station.owner.verifiedUser.user:id,name,phone',
        ];
    }
}
