<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CustomerChargingStationController extends Controller
{
    private const AVAILABLE_CHARGER_STATUSES = [
        'available', 'active', 'operational', 'working', 'ready',
        'متاح', 'متاحة', 'جاهز',
    ];

    private const ACTIVE_STATION_STATUSES = [
        'active', 'available', 'open', 'operational',
        'نشط', 'متاح', 'متاحة', 'مفتوح',
    ];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'location' => ['sometimes', 'string', 'max:255'],
            'city' => ['sometimes', 'string', 'max:120'],
            'charger_type' => ['sometimes', 'string', 'max:100'],
            'charger_status' => ['sometimes', 'string', 'max:30'],
            'station_status' => ['sometimes', 'string', 'max:30'],
            'available' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        $stations = Station::query()
            ->select([
                'station_id', 'station_name', 'city', 'address', 'charger_count', 'station_image',
                'latitude', 'longitude', 'contact_number', 'opening_time', 'closing_time',
                'station_status', 'owner_id',
            ])
            ->with($this->relations())
            ->where('review_status', 'approved')
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters) {
                $term = trim($filters['q']);
                $query->where(function ($search) use ($term) {
                    $search->where('station_name', 'like', "%{$term}%")
                        ->orWhere('address', 'like', "%{$term}%")
                        ->orWhereHas('owner.verifiedUser.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$term}%"));
                });
            })
            ->when(isset($filters['location']) && trim($filters['location']) !== '', fn ($query) => $query->where('address', 'like', '%' . trim($filters['location']) . '%'))
            ->when(isset($filters['city']) && trim($filters['city']) !== '', fn ($query) => $query->whereRaw('LOWER(TRIM(city)) = ?', [mb_strtolower(trim($filters['city']))]))
            ->when(isset($filters['station_status']), fn ($query) => $query->whereRaw('LOWER(TRIM(station_status)) = ?', [mb_strtolower(trim($filters['station_status']))]))
            ->when(isset($filters['charger_type']), function ($query) use ($filters) {
                $type = mb_strtolower(trim($filters['charger_type']));
                $query->whereHas('chargers', fn ($chargerQuery) => $chargerQuery
                    ->whereRaw('LOWER(TRIM(charger_type)) = ?', [$type]));
            })
            ->when(isset($filters['charger_status']), function ($query) use ($filters) {
                $status = mb_strtolower(trim($filters['charger_status']));
                $query->whereHas('chargers', fn ($chargerQuery) => $chargerQuery
                    ->whereRaw('LOWER(TRIM(charger_status)) = ?', [$status]));
            })
            ->when(($filters['available'] ?? null) === true || ($filters['available'] ?? null) === '1', function ($query) {
                $query->whereHas('chargers', fn ($chargerQuery) => $chargerQuery
                    ->whereRaw('LOWER(TRIM(charger_status)) IN (' . $this->placeholders(count(self::AVAILABLE_CHARGER_STATUSES)) . ')', self::AVAILABLE_CHARGER_STATUSES));
            })
            ->when(($filters['available'] ?? null) === false || ($filters['available'] ?? null) === '0', function ($query) {
                $query->whereDoesntHave('chargers', fn ($chargerQuery) => $chargerQuery
                    ->whereRaw('LOWER(TRIM(charger_status)) IN (' . $this->placeholders(count(self::AVAILABLE_CHARGER_STATUSES)) . ')', self::AVAILABLE_CHARGER_STATUSES));
            })
            ->orderBy('station_name')
            ->paginate($filters['per_page'] ?? 15);

        $stations->through(fn (Station $station) => $this->addAvailabilityAndPricing($station));

        return response()->json($stations);
    }

    public function show(int $station): JsonResponse
    {
        $record = Station::query()
            ->select([
                'station_id', 'station_name', 'city', 'address', 'charger_count', 'station_image',
                'latitude', 'longitude', 'contact_number', 'opening_time', 'closing_time',
                'station_status', 'owner_id', 'review_status',
            ])
            ->with($this->relations())
            ->where('review_status', 'approved')
            ->findOrFail($station);

        return response()->json([
            'data' => $this->addAvailabilityAndPricing($record),
            'pricing_note' => 'لا يتضمن مخطط قاعدة البيانات الحالي سعراً للشحن؛ لذلك يعرض السعر كغير متاح.',
        ]);
    }

    public function recommend(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== 'customer') {
            return response()->json(['message' => 'هذا المسار مخصص لحسابات العملاء.'], 403);
        }

        if ($user->isSuspended()) {
            return response()->json(['message' => 'الحساب غير نشط.'], 403);
        }

        $customer = Customer::query()->find($user->id);
        if (! $customer) {
            return response()->json(['message' => 'ملف العميل غير موجود.'], 404);
        }

        $filters = $request->validate([
            'model_id' => ['sometimes', 'integer', 'exists:models,model_id'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'limit' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        $registeredModels = $customer->carModels()
            ->with('manufacturer:manufacturer_id,manufacturer_name')
            ->orderBy('model_name')
            ->get(['models.model_id', 'model_name', 'manufacturer_id', 'manufacturing_year', 'battery_capacity', 'charger_type']);

        if ($registeredModels->isEmpty()) {
            return response()->json(['message' => 'سجّل موديل سيارتك أولاً للحصول على اقتراح متوافق.'], 422);
        }

        if (isset($filters['model_id'])) {
            $vehicle = $registeredModels->firstWhere('model_id', (int) $filters['model_id']);
            if (! $vehicle) {
                return response()->json(['message' => 'الموديل المحدد غير مسجل في حسابك.'], 422);
            }
        } elseif ($registeredModels->count() === 1) {
            $vehicle = $registeredModels->first();
        } else {
            return response()->json([
                'message' => 'اختر إحدى سياراتك المسجلة لتحديد نوع الشاحن المتوافق.',
                'registered_vehicles' => $registeredModels->map(fn ($model) => [
                    'model_id' => $model->model_id,
                    'model_name' => $model->model_name,
                    'charger_type' => $model->charger_type,
                ])->values(),
            ], 422);
        }

        [$latitude, $longitude, $locationSource] = $this->coordinates($filters, $customer->current_location);
        $hasCoordinates = $latitude !== null && $longitude !== null;
        $vehicleConnector = $this->normalizeConnector($vehicle->charger_type);
        if ($vehicleConnector === '') {
            return response()->json(['message' => 'نوع منفذ الشحن غير محدد في موديل السيارة المسجل.'], 422);
        }

        $stations = Station::query()
            ->with($this->relations())
            ->where('review_status', 'approved')
            ->whereHas('chargers', fn ($chargerQuery) => $chargerQuery
                ->whereRaw('LOWER(TRIM(charger_status)) IN (' . $this->placeholders(count(self::AVAILABLE_CHARGER_STATUSES)) . ')', self::AVAILABLE_CHARGER_STATUSES))
            ->get()
            ->filter(fn (Station $station) => in_array(
                mb_strtolower(trim($station->station_status)),
                self::ACTIVE_STATION_STATUSES,
                true
            ))
            ->map(function (Station $station) use ($vehicleConnector, $latitude, $longitude, $hasCoordinates) {
                $matchingChargers = $station->chargers
                    ->filter(fn ($charger) => in_array(
                        mb_strtolower(trim($charger->charger_status)),
                        self::AVAILABLE_CHARGER_STATUSES,
                        true
                    ) && $this->connectorsCompatible($vehicleConnector, $this->normalizeConnector($charger->charger_type)))
                    ->values();

                if ($matchingChargers->isEmpty()) {
                    return null;
                }

                $station->setRelation('chargers', $matchingChargers);
                $station->setAttribute('compatible_chargers_count', $matchingChargers->count());
                $station->setAttribute('distance_km', $hasCoordinates
                    ? round($this->distanceKm($latitude, $longitude, (float) $station->latitude, (float) $station->longitude), 2)
                    : null);

                return $this->addAvailabilityAndPricing($station);
            })
            ->filter()
            ->sort(function (Station $left, Station $right) use ($hasCoordinates) {
                if ($hasCoordinates && $left->distance_km !== $right->distance_km) {
                    return $left->distance_km <=> $right->distance_km;
                }

                $byCompatibleChargerCount = $right->compatible_chargers_count <=> $left->compatible_chargers_count;
                return $byCompatibleChargerCount !== 0
                    ? $byCompatibleChargerCount
                    : $left->station_id <=> $right->station_id;
            })
            ->take($filters['limit'] ?? 10)
            ->values();

        return response()->json([
            'vehicle' => [
                'model_id' => $vehicle->model_id,
                'model_name' => $vehicle->model_name,
                'manufacturer' => $vehicle->manufacturer?->manufacturer_name,
                'charger_type' => $vehicle->charger_type,
            ],
            'location' => [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'source' => $locationSource,
                'distance_sorting_applied' => $hasCoordinates,
            ],
            'data' => $stations,
            'pricing_note' => 'لا يتضمن مخطط قاعدة البيانات الحالي سعراً للشحن؛ لذلك يعرض السعر كغير متاح.',
        ]);
    }

    private function relations(): array
    {
        return [
            'chargers:station_id,charger_id,charger_capacity,charger_type,charger_status,price_per_kwh,tariff_currency',
            'owner:user_id',
            'owner.verifiedUser:user_id',
            'owner.verifiedUser.user:id,name,phone',
        ];
    }

    private function addAvailabilityAndPricing(Station $station): Station
    {
        $chargers = $station->chargers->map(function ($charger) {
            $charger->setAttribute('price_per_kwh', (float) $charger->price_per_kwh);
            $charger->setAttribute('tariff_currency', $charger->tariff_currency ?: 'YER');
            return $charger;
        });

        $station->setRelation('chargers', $chargers);
        $station->setAttribute('station_image_url', $this->stationImageUrl($station->station_image));
        $station->setAttribute('has_available_chargers', $chargers->contains(fn ($charger) => in_array(
            mb_strtolower(trim($charger->charger_status)),
            self::AVAILABLE_CHARGER_STATUSES,
            true
        )));
        $station->setAttribute('pricing_available', $chargers->contains(fn ($charger) => (float) $charger->price_per_kwh > 0));
        $station->setAttribute('pricing_note', $station->pricing_available ? null : 'لم تحدد المحطة تعرفة الشحن بعد.');

        return $station;
    }

    private function stationImageUrl(?string $path): ?string
    {
        if (! $path || $path === 'stations/default.jpg') {
            return null;
        }

        $url = Storage::disk('public')->url($path);
        if (config('filesystems.disks.public.driver') === 'local') {
            $urlPath = parse_url($url, PHP_URL_PATH);
            if (is_string($urlPath) && $urlPath !== '') {
                return request()->getSchemeAndHttpHost().$urlPath;
            }
        }

        return $url;
    }

    /** @return array{0: ?float, 1: ?float, 2: string} */
    private function coordinates(array $filters, ?string $storedLocation): array
    {
        if (isset($filters['latitude'], $filters['longitude'])) {
            return [(float) $filters['latitude'], (float) $filters['longitude'], 'request'];
        }

        if ($storedLocation !== null
            && preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*[,،]\s*(-?\d+(?:\.\d+)?)\s*$/u', $storedLocation, $matches)) {
            $latitude = (float) $matches[1];
            $longitude = (float) $matches[2];
            if ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
                return [$latitude, $longitude, 'customer_profile'];
            }
        }

        return [null, null, 'unavailable'];
    }

    private function normalizeConnector(string $connector): string
    {
        $value = mb_strtolower(preg_replace('/[\s\/-]+/u', '', trim($connector)) ?? trim($connector));

        return match ($value) {
            'ccs1' => 'ccs1',
            'ccs2' => 'ccs2',
            'ccs' => 'ccs',
            'gbt' => 'gbt',
            'chademo' => 'chademo',
            'nacs', 'tesla' => 'nacs',
            default => $value,
        };
    }

    private function connectorsCompatible(string $vehicleConnector, string $chargerConnector): bool
    {
        if ($vehicleConnector === $chargerConnector) {
            return true;
        }

        // Some imported records store the CCS family without a plug variant.
        return ($vehicleConnector === 'ccs' && in_array($chargerConnector, ['ccs1', 'ccs2'], true))
            || ($chargerConnector === 'ccs' && in_array($vehicleConnector, ['ccs1', 'ccs2'], true));
    }

    private function distanceKm(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $earthRadiusKm = 6371.0088;
        $latitudeDelta = deg2rad($toLatitude - $fromLatitude);
        $longitudeDelta = deg2rad($toLongitude - $fromLongitude);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($fromLatitude)) * cos(deg2rad($toLatitude)) * sin($longitudeDelta / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1, sqrt($a)));
    }

    private function placeholders(int $count): string
    {
        return implode(', ', array_fill(0, $count, '?'));
    }
}
