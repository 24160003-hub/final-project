<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\CarModel;
use App\Models\Manufacturer;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CarDealerCarController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate(['showroom_id' => ['sometimes', 'integer']]);
        $query = Car::query()->where('dealer_id', $request->user()->id);
        if (isset($validated['showroom_id'])) {
            $this->ownedShowroom($request, (int) $validated['showroom_id'])->firstOrFail();
            $query->where('showroom_id', $validated['showroom_id']);
        }
        $cars = $query->with(['carModel.manufacturer', 'images', 'showroom'])
            ->orderByDesc('car_id')->get();
        return response()->json(['data' => $cars->map(fn (Car $car) => $this->serialize($car, $request))]);
    }

    public function show(Request $request, int $carId)
    {
        return response()->json(['data' => $this->serialize($this->ownedCar($request, $carId), $request)]);
    }

    public function store(Request $request)
    {
        $data = $this->validateCar($request, true);
        $showroom = $this->approvedShowroom($request, (int) $data['showroom_id']);
        $paths = [];
        try {
            $car = DB::transaction(function () use ($request, $data, $showroom, &$paths): Car {
                $model = $this->resolveModel($data);
                $car = Car::query()->create([
                    'model_id' => $model->model_id,
                    'price' => $data['price'],
                    'price_currency' => $data['price_currency'] ?? 'YER',
                    'car_status' => $data['car_status'] ?? 'available',
                    'description' => $data['description'] ?? null,
                    'dealer_id' => $request->user()->id,
                    'showroom_id' => $showroom->showroom_id,
                    'review_status' => 'approved',
                    'submitted_at' => now(),
                    'condition' => $data['condition'],
                    'mileage_km' => $data['mileage_km'],
                ]);
                $this->storeImages($request, $car, $paths);
                return $car->load(['carModel.manufacturer', 'images', 'showroom']);
            });
        } catch (\Throwable $error) {
            foreach ($paths as $path) Storage::disk('local')->delete($path);
            throw $error;
        }
        return response()->json(['message' => 'تم نشر السيارة مباشرة.', 'data' => $this->serialize($car, $request)], 201);
    }

    public function update(Request $request, int $carId)
    {
        $car = $this->ownedCar($request, $carId);
        $data = $this->validateCar($request, false, $car->images()->count());
        $showroom = array_key_exists('showroom_id', $data)
            ? $this->approvedShowroom($request, (int) $data['showroom_id'])
            : null;
        $newPaths = [];
        try {
            $car = DB::transaction(function () use ($request, $car, $data, $showroom, &$newPaths): Car {
                $model = $this->resolveModel($data);
                $car->carModel()->associate($model);
                $car->price = $data['price'];
                if (array_key_exists('price_currency', $data)) $car->price_currency = $data['price_currency'];
                $car->car_status = $data['car_status'] ?? $car->car_status;
                $car->description = $data['description'] ?? null;
                if ($showroom !== null) $car->showroom()->associate($showroom);
                $car->condition = $data['condition'];
                $car->mileage_km = $data['mileage_km'];
                $car->save();
                if ($request->hasFile('images')) {
                    $this->storeImages($request, $car, $newPaths);
                }
                return $car->load(['carModel.manufacturer', 'images', 'showroom']);
            });
        } catch (\Throwable $error) {
            foreach ($newPaths as $path) Storage::disk('local')->delete($path);
            throw $error;
        }
        return response()->json(['message' => 'تم تحديث السيارة.', 'data' => $this->serialize($car, $request)]);
    }

    public function destroy(Request $request, int $carId)
    {
        $car = $this->ownedCar($request, $carId);
        if ($car->bookings()->exists() || $car->ratings()->exists() || $car->favorites()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف سيارة مرتبطة بحجوزات أو تقييمات أو مفضلة.', 'code' => 'car_has_activity'], 409);
        }
        $paths = $car->images()->pluck('image_path')->all();
        DB::transaction(fn () => $car->delete());
        foreach ($paths as $path) Storage::disk('local')->delete($path);
        return response()->json(['message' => 'تم حذف السيارة.']);
    }

    public function availability(Request $request, int $carId)
    {
        $validated = $request->validate([
            'car_status' => ['required', 'string', 'in:available,unavailable'],
        ]);
        $car = $this->ownedCar($request, $carId);
        $car->car_status = $validated['car_status'];
        $car->save();
        return response()->json(['message' => 'تم تحديث توفر السيارة.', 'data' => $this->serialize($car->load(['carModel.manufacturer', 'images']), $request)]);
    }

    public function image(Request $request, int $carId, int $imageId): BinaryFileResponse
    {
        $car = $this->ownedCar($request, $carId);
        $image = $car->images()->where('car_image_id', $imageId)->firstOrFail();
        $disk = Storage::disk('local');
        abort_unless($disk->exists($image->image_path), 404);
        $absolutePath = $disk->path($image->image_path);
        $info = @getimagesize($absolutePath);
        $mime = is_array($info) ? ($info['mime'] ?? null) : null;
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);
        return response()->file($absolutePath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.basename($image->image_path).'"',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function validateCar(Request $request, bool $creating, int $existingImageCount = 0): array
    {
        $imageLimit = $creating ? 4 : max(0, 4 - $existingImageCount);

        return $request->validate([
            'manufacturer' => ['required', 'string', 'max:120'],
            'showroom_id' => [$creating ? 'required' : 'sometimes', 'integer'],
            'model' => ['required', 'string', 'max:120'],
            'year' => ['required', 'integer', 'between:1990,'.(now()->year + 1)],
            'battery_kwh' => ['required', 'numeric', 'gt:0', 'max:300'],
            'range_km' => ['required', 'integer', 'between:1,3000'],
            'mileage_km' => ['required', 'integer', 'min:0', 'max:2000000'],
            'condition' => ['required', 'string', 'in:new,used'],
            'connector' => ['required', 'string', 'in:CCS2,GB/T,CHAdeMO'],
            'price' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'price_currency' => ['sometimes', 'string', 'in:USD,SAR,YER'],
            'description' => ['nullable', 'string', 'max:5000'],
            'car_status' => ['nullable', 'string', 'in:available,unavailable'],
            // Keep accepting the legacy flag, but image updates now append and
            // never delete existing stored photographs.
            'replace_images' => ['sometimes', 'boolean'],
            'images' => [$creating ? 'required' : 'sometimes', 'array', 'max:'.$imageLimit],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'images.required' => 'أضف صورة واحدة على الأقل للسيارة.',
            'images.max' => 'الحد الأقصى 4 صور للسيارة، بما فيها الصور الموجودة مسبقًا.',
            'images.*.image' => 'يجب اختيار ملفات صور صالحة.',
            'images.*.mimes' => 'الصيغ المدعومة: JPG وJPEG وPNG وWebP.',
            'images.*.max' => 'يجب ألا يتجاوز حجم كل صورة 5 ميجابايت.',
        ]);
    }

    private function resolveModel(array $data): CarModel
    {
        $manufacturer = Manufacturer::query()->firstOrCreate(['manufacturer_name' => trim($data['manufacturer'])]);
        return CarModel::query()->firstOrCreate([
            'model_name' => trim($data['model']),
            'manufacturer_id' => $manufacturer->manufacturer_id,
            'manufacturing_year' => (int) $data['year'],
            'battery_capacity' => $data['battery_kwh'],
            'range_km' => $data['range_km'],
            'charger_type' => $data['connector'],
        ]);
    }

    private function storeImages(Request $request, Car $car, array &$paths): void
    {
        $nextSortOrder = $car->images()->count();
        foreach (array_values($request->file('images', [])) as $index => $file) {
            $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
            $name = Str::uuid().'.'.$extension;
            $path = $file->storeAs('car-images/'.$car->car_id, $name, 'local');
            $paths[] = $path;
            $car->images()->create([
                'image_path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'sort_order' => $nextSortOrder + $index,
            ]);
        }
    }

    /** Create one admin activity notification for the newly submitted car. */
    private function notifyAdminsOfNewCar(Car $car, int $dealerId): void
    {
        $adminIds = DB::table('admins')->orderBy('admin_id')->pluck('admin_id')->all();
        if ($adminIds === []) {
            return;
        }

        $title = 'طلب مراجعة سيارة #'.$car->car_id;
        if (Notification::query()
            ->where('notification_type', 'car_review')
            ->where('notification_title', $title)
            ->exists()) {
            return;
        }

        $dealerName = (string) DB::table('users')->where('id', $dealerId)->value('name');
        $model = $car->carModel;
        $vehicleName = trim(implode(' ', array_filter([
            $model?->manufacturer?->manufacturer_name,
            $model?->model_name,
            $model?->manufacturing_year,
        ], fn ($value) => $value !== null && $value !== '')));

        $notification = Notification::query()->create([
            'notification_title' => $title,
                'content' => 'وكيل السيارات: '.$dealerName
                .' | الفرع: '.($car->showroom?->showroom_name ?? 'غير محدد')
                .' | السيارة: '.($vehicleName !== '' ? $vehicleName : 'سيارة جديدة')
                .' | النوع: طلب إضافة سيارة للمراجعة',
            'notification_type' => 'car_review',
            'notification_time' => now(),
        ]);
        $notification->users()->sync($adminIds);
    }

    private function ownedCar(Request $request, int $carId): Car
    {
        return Car::query()->where('dealer_id', $request->user()->id)
            ->with(['carModel.manufacturer', 'images'])->findOrFail($carId);
    }

    private function approvedShowroom(Request $request, int $showroomId): \App\Models\Showroom
    {
        return $this->ownedShowroom($request, $showroomId)
            ->where('review_status', 'approved')->firstOrFail();
    }

    private function ownedShowroom(Request $request, int $showroomId): \Illuminate\Database\Eloquent\Builder
    {
        return \App\Models\Showroom::query()
            ->where('showroom_id', $showroomId)
            ->where('user_id', $request->user()->id);
    }

    private function serialize(Car $car, Request $request): array
    {
        return [
            'id' => $car->car_id,
            'manufacturer' => $car->carModel?->manufacturer?->manufacturer_name ?? '',
            'model' => $car->carModel?->model_name ?? '',
            'year' => $car->carModel?->manufacturing_year,
            'battery_kwh' => $car->carModel?->battery_capacity,
            'range_km' => $car->carModel?->range_km,
            'mileage_km' => $car->mileage_km,
            'condition' => $car->condition,
            'connector' => $car->carModel?->charger_type ?? '',
            'price' => (float) $car->price,
            'price_currency' => $car->price_currency ?: 'YER',
            'description' => $car->description,
            'status' => $car->car_status,
            'review_status' => $car->review_status,
            'showroom_id' => $car->showroom_id,
            'showroom_name' => $car->showroom?->showroom_name,
            'showroom_review_status' => $car->showroom?->review_status,
            'submitted_at' => $car->submitted_at?->toIso8601String(),
            'rejection_reason' => $car->rejection_reason,
            'images' => $car->images->map(fn (CarImage $image) => [
                'id' => $image->car_image_id,
                'original_name' => $image->original_name,
                'url' => $request->getSchemeAndHttpHost().'/api/auth/car-dealer/cars/'.$car->car_id.'/images/'.$image->car_image_id,
            ])->values(),
        ];
    }
}
