<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\CarModel;
use App\Models\Customer;
use App\Models\Manufacturer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerVehicleController extends Controller
{
    public function manufacturers(): JsonResponse
    {
        return response()->json([
            'data' => Manufacturer::query()
                ->orderBy('manufacturer_name')
                ->get(['manufacturer_id', 'manufacturer_name']),
        ]);
    }

    public function models(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'manufacturer_id' => ['sometimes', 'integer', 'exists:manufacturers,manufacturer_id'],
        ]);

        $models = CarModel::query()
            ->with('manufacturer:manufacturer_id,manufacturer_name')
            ->when(isset($filters['manufacturer_id']), fn ($query) => $query->where('manufacturer_id', $filters['manufacturer_id']))
            ->orderBy('model_name')
            ->get(['model_id', 'model_name', 'manufacturer_id', 'manufacturing_year', 'battery_capacity', 'charger_type']);

        return response()->json(['data' => $models]);
    }

    public function vehicles(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $catalog = CarModel::query()
            ->with([
                'manufacturer:manufacturer_id,manufacturer_name',
                'cars' => fn ($query) => $query
                    ->select(['car_id', 'model_id', 'price', 'car_status', 'description', 'dealer_id'])
                    ->whereRaw('LOWER(TRIM(car_status)) = ?', ['available'])
                    ->with('carDealer.verifiedUser.user:id,name'),
            ])
            ->orderBy('model_name')
            ->get(['model_id', 'model_name', 'manufacturer_id', 'manufacturing_year', 'battery_capacity', 'charger_type']);

        $saved = $customer->carModels()
            ->with('manufacturer:manufacturer_id,manufacturer_name')
            ->orderBy('model_name')
            ->get(['models.model_id', 'model_name', 'manufacturer_id', 'manufacturing_year', 'battery_capacity', 'charger_type']);

        $customer->load('currentModel.manufacturer:manufacturer_id,manufacturer_name');

        return response()->json(['data' => [
            'catalog' => $catalog,
            'saved' => $saved,
            'current_vehicle' => $customer->currentModel,
        ]]);
    }

    public function index(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        return response()->json([
            'data' => $customer->carModels()
                ->with('manufacturer:manufacturer_id,manufacturer_name')
                ->orderBy('model_name')
                ->get(['models.model_id', 'model_name', 'manufacturer_id', 'manufacturing_year', 'battery_capacity', 'charger_type']),
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $customer->load('currentModel.manufacturer:manufacturer_id,manufacturer_name');

        return response()->json(['data' => [
            'model_id' => $customer->current_model_id,
            'model' => $customer->currentModel,
        ]]);
    }

    public function setCurrent(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $data = $request->validate([
            'model_id' => ['present', 'nullable', 'integer', 'exists:models,model_id'],
        ]);

        if ($data['model_id'] !== null) {
            $customer->carModels()->syncWithoutDetaching([$data['model_id']]);
        }

        $customer->current_model_id = $data['model_id'];
        $customer->save();
        $customer->load('currentModel.manufacturer:manufacturer_id,manufacturer_name');

        return response()->json([
            'message' => 'تم تحديث السيارة الحالية.',
            'data' => [
                'model_id' => $customer->current_model_id,
                'model' => $customer->currentModel,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $data = $request->validate([
            'model_id' => ['required', 'integer', 'exists:models,model_id'],
        ]);

        if ($customer->carModels()->where('models.model_id', $data['model_id'])->exists()) {
            return response()->json(['message' => 'هذه السيارة مسجلة مسبقاً.'], 409);
        }

        $customer->carModels()->attach($data['model_id']);

        return response()->json([
            'message' => 'تمت إضافة السيارة إلى ملفك.',
            'data' => CarModel::query()->with('manufacturer:manufacturer_id,manufacturer_name')->findOrFail($data['model_id']),
        ], 201);
    }

    public function destroy(Request $request, int $model): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $removed = $customer->carModels()->detach($model);
        if ($removed === 0) {
            return response()->json(['message' => 'السيارة غير مسجلة في ملفك.'], 404);
        }

        if ((int) $customer->current_model_id === $model) {
            $customer->current_model_id = null;
            $customer->save();
        }

        return response()->json(['message' => 'تم حذف السيارة من ملفك.']);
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
