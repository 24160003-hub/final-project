<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Showroom;
use App\Models\CurrencyExchangeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CustomerCarCatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'manufacturer_id' => ['sometimes', 'integer', 'exists:manufacturers,manufacturer_id'],
            'dealer_id' => ['sometimes', 'integer', 'exists:car_dealers,user_id'],
            'showroom_id' => ['sometimes', 'integer', 'exists:showrooms,showroom_id'],
            'year' => ['sometimes', 'integer', 'between:1886,2200'],
            'charger_type' => ['sometimes', 'string', 'max:100'],
            'min_price' => ['sometimes', 'numeric', 'min:0'],
            'max_price' => ['sometimes', 'numeric', 'min:0'],
            'price_currency' => ['sometimes', 'string', Rule::in(CurrencyExchangeService::SUPPORTED)],
            'sort' => ['sometimes', Rule::in(['price_asc', 'price_desc', 'newest'])],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        if (isset($filters['min_price'], $filters['max_price'])
            && (float) $filters['max_price'] < (float) $filters['min_price']) {
            return response()->json([
                'message' => 'نطاق السعر غير صحيح.',
                'errors' => ['max_price' => ['يجب أن يكون الحد الأعلى مساوياً للحد الأدنى أو أكبر منه.']],
            ], 422);
        }

        $currencyService = app(CurrencyExchangeService::class);
        $rate = $currencyService->current();
        $priceCurrency = strtoupper($filters['price_currency'] ?? 'USD');
        // Normalize every stored car price to YER for filtering and sorting,
        // so mixed source currencies are compared on the same scale.
        $usdRateSql = number_format((float) $rate->usd_to_yer, 6, '.', '');
        $sarRateSql = number_format((float) $rate->sar_to_yer, 6, '.', '');
        $priceInYer = "CASE UPPER(COALESCE(price_currency, 'YER')) WHEN 'USD' THEN price * {$usdRateSql} WHEN 'SAR' THEN price * {$sarRateSql} ELSE price END";
        $priceRanges = [];
        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            foreach (CurrencyExchangeService::SUPPORTED as $sourceCurrency) {
                $priceRanges[$sourceCurrency] = [
                    'min' => isset($filters['min_price']) ? $currencyService->convert((float) $filters['min_price'], $priceCurrency, $sourceCurrency, $rate) : null,
                    'max' => isset($filters['max_price']) ? $currencyService->convert((float) $filters['max_price'], $priceCurrency, $sourceCurrency, $rate) : null,
                ];
            }
        }

        $cars = Car::query()
            ->select(['car_id', 'model_id', 'price', 'price_currency', 'car_status', 'description', 'dealer_id', 'showroom_id', 'condition', 'mileage_km'])
            ->with($this->publicRelations())
            ->whereIn(DB::raw('LOWER(TRIM(car_status))'), ['available', 'unavailable'])
            ->when(isset($filters['manufacturer_id']), function ($query) use ($filters) {
                $query->whereHas('carModel', fn ($modelQuery) => $modelQuery->where('manufacturer_id', $filters['manufacturer_id']));
            })
            ->when(isset($filters['dealer_id']), fn ($query) => $query->where('dealer_id', $filters['dealer_id']))
            ->when(isset($filters['showroom_id']), function ($query) use ($filters) {
                $query->whereHas('showroom', fn ($showroomQuery) => $showroomQuery
                    ->where('review_status', 'approved'));
                $query->where('showroom_id', $filters['showroom_id']);
            })
            ->when(isset($filters['year']), fn ($query) => $query->whereHas('carModel', fn ($modelQuery) => $modelQuery->where('manufacturing_year', $filters['year'])))
            ->when(isset($filters['charger_type']), fn ($query) => $query->whereHas('carModel', fn ($modelQuery) => $modelQuery->where('charger_type', $filters['charger_type'])))
            ->when($priceRanges !== [], function ($query) use ($priceRanges): void {
                $query->where(function ($allCurrencies) use ($priceRanges): void {
                    foreach ($priceRanges as $currency => $range) {
                        $allCurrencies->orWhere(function ($source) use ($currency, $range): void {
                            if ($currency === 'YER') {
                                $source->where(function ($legacy) {
                                    $legacy->where('price_currency', 'YER')->orWhereNull('price_currency');
                                });
                            } else {
                                $source->where('price_currency', $currency);
                            }
                            if ($range['min'] !== null) $source->where('price', '>=', $range['min']);
                            if ($range['max'] !== null) $source->where('price', '<=', $range['max']);
                        });
                    }
                });
            })
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters) {
                $term = trim($filters['q']);
                $query->where(function ($search) use ($term) {
                    $search->where('description', 'like', "%{$term}%")
                        ->orWhereHas('carModel', fn ($modelQuery) => $modelQuery
                            ->where('model_name', 'like', "%{$term}%")
                            ->orWhereHas('manufacturer', fn ($manufacturerQuery) => $manufacturerQuery->where('manufacturer_name', 'like', "%{$term}%")))
                        ->orWhereHas('carDealer.verifiedUser.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('carDealer.showrooms', fn ($showroomQuery) => $showroomQuery
                            ->where('review_status', 'approved')
                            ->where(function ($details) use ($term) {
                                $details->where('showroom_name', 'like', "%{$term}%")
                                    ->orWhere('showroom_location', 'like', "%{$term}%")
                                    ->orWhere('showroom_address', 'like', "%{$term}%");
                            }));
                });
            })
            ->when(($filters['sort'] ?? null) === 'price_asc', fn ($query) => $query->orderByRaw($priceInYer))
            ->when(($filters['sort'] ?? null) === 'price_desc', fn ($query) => $query->orderByRaw($priceInYer.' DESC'))
            ->when(($filters['sort'] ?? 'newest') === 'newest', fn ($query) => $query->orderByDesc('car_id'))
            ->paginate($filters['per_page'] ?? 15);

        $cars->getCollection()->each(function (Car $car) use ($request, $currencyService, $rate): void {
            $car->setAttribute('is_available', strtolower(trim((string) $car->car_status)) === 'available');
            $sourceCurrency = strtoupper($car->price_currency ?: 'YER');
            $car->setAttribute('price_currency', $sourceCurrency);
            $car->setAttribute('price_usd', $currencyService->convert((float) $car->price, $sourceCurrency, 'USD', $rate));
            $car->setAttribute('deposit_amount', round((float) $car->price_usd * config('booking.deposit_percent') / 100, 2));
            $car->setAttribute('deposit_currency', 'USD');
            $car->setAttribute('exchange_rate_id', $rate->id);
            $car->setAttribute('deposit_percent', config('booking.deposit_percent'));
            $this->attachMediaUrls($car, $request);
        });
        return response()->json($cars);
    }

    public function show(int $car): JsonResponse
    {
        $record = Car::query()
            ->select(['car_id', 'model_id', 'price', 'price_currency', 'car_status', 'description', 'dealer_id', 'showroom_id', 'condition', 'mileage_km'])
            ->with($this->publicRelations())
            ->findOrFail($car);

        $record->setAttribute('is_available', strtolower(trim($record->car_status)) === 'available');
        $currencyService = app(CurrencyExchangeService::class);
        $rate = $currencyService->current();
        $sourceCurrency = strtoupper($record->price_currency ?: 'YER');
        $record->setAttribute('price_currency', $sourceCurrency);
        $record->setAttribute('price_usd', $currencyService->convert((float) $record->price, $sourceCurrency, 'USD', $rate));
        $record->setAttribute('deposit_amount', round((float) $record->price_usd * config('booking.deposit_percent') / 100, 2));
        $record->setAttribute('deposit_currency', 'USD');
        $record->setAttribute('exchange_rate_id', $rate->id);
        $record->setAttribute('deposit_percent', config('booking.deposit_percent'));
        $this->attachMediaUrls($record, request());

        return response()->json(['data' => $record]);
    }

    public function showrooms(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'location' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        $showrooms = Showroom::query()
            ->select(['showroom_id', 'showroom_name', 'showroom_location', 'showroom_address', 'user_id', 'review_status'])
            ->with([
                'carDealer:user_id',
                'carDealer.verifiedUser.user:id,name',
            ])
            ->withCount(['cars as available_cars_count' => function ($carQuery) {
                $carQuery
                    ->whereRaw('LOWER(TRIM(car_status)) = ?', ['available']);
            }])
            ->where('review_status', 'approved')
            ->when(isset($filters['location']) && trim($filters['location']) !== '', function ($query) use ($filters) {
                $location = trim($filters['location']);
                $query->where(function ($search) use ($location) {
                    $search->where('showroom_location', 'like', "%{$location}%")
                        ->orWhere('showroom_address', 'like', "%{$location}%");
                });
            })
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters) {
                $term = trim($filters['q']);
                $query->where(function ($search) use ($term) {
                    $search->where('showroom_name', 'like', "%{$term}%")
                        ->orWhere('showroom_location', 'like', "%{$term}%")
                        ->orWhere('showroom_address', 'like', "%{$term}%")
                        ->orWhereHas('carDealer.verifiedUser.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('showroom_name')
            ->paginate($filters['per_page'] ?? 15);

        $showrooms->getCollection()->each(function (Showroom $showroom) use ($request) {
            $showroom->setAttribute('image_url', $request->getSchemeAndHttpHost().'/api/customer/v1/showrooms/'.$showroom->showroom_id.'/image');
        });

        return response()->json($showrooms);
    }

    public function carImage(int $carId, int $imageId): BinaryFileResponse
    {
        $image = \App\Models\CarImage::query()->where('car_id', $carId)->where('car_image_id', $imageId)->firstOrFail();
        Car::query()->findOrFail($carId);
        return $this->serveImage($image->image_path);
    }

    public function showroomImage(int $showroomId): BinaryFileResponse
    {
        $showroom = Showroom::query()->where('review_status', 'approved')->findOrFail($showroomId);
        $path = $showroom->image_path;
        if (! is_string($path) || trim($path) === '') {
            $path = \App\Models\Document::query()->where('user_id', $showroom->user_id)
                ->where('document_type', 'showroom_image')->orderByDesc('document_id')->value('document_link');
        }
        abort_unless(is_string($path) && $path !== '', 404);
        return $this->serveImage($path);
    }

    private function attachMediaUrls(Car $car, Request $request): void
    {
        foreach ($car->images as $image) {
            $image->setAttribute('url', $request->getSchemeAndHttpHost().'/api/customer/v1/cars/'.$car->car_id.'/images/'.$image->car_image_id);
        }
        if ($car->showroom) {
            $car->showroom->setAttribute('image_url', $request->getSchemeAndHttpHost().'/api/customer/v1/showrooms/'.$car->showroom->showroom_id.'/image');
        }
    }

    private function serveImage(string $path): BinaryFileResponse
    {
        abort_if(str_contains($path, '..'), 404);
        foreach (['local', 'public'] as $diskName) {
            $disk = Storage::disk($diskName);
            if (! $disk->exists($path)) continue;
            $absolute = $disk->path($path);
            $mime = @getimagesize($absolute)['mime'] ?? null;
            abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true), 404);
            return response()->file($absolute, ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=3600']);
        }
        abort(404);
    }

    private function publicRelations(): array
    {
        return [
            'carModel:model_id,model_name,manufacturer_id,manufacturing_year,battery_capacity,charger_type',
            'carModel.manufacturer:manufacturer_id,manufacturer_name',
            'images:car_image_id,car_id,sort_order',
            'showroom:showroom_id,showroom_name,showroom_location,showroom_address,user_id,review_status',
            'carDealer:user_id',
            'carDealer.verifiedUser:user_id',
            'carDealer.verifiedUser.user:id,name',
            'carDealer.showrooms:showroom_id,user_id,showroom_name,showroom_location,showroom_address,review_status',
        ];
    }
}
