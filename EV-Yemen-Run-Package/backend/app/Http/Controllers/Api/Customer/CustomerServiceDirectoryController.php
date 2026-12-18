<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\ServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerServiceDirectoryController extends Controller
{
    public function facilities(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'location' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', Rule::in(['workshop', 'spare_parts'])],
            'service_type' => ['sometimes', 'string', 'max:50'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        $facilities = $this->eligibleFacilities()
            ->with($this->facilityRelations())
            ->when(isset($filters['location']) && trim($filters['location']) !== '', function ($query) use ($filters) {
                $location = trim($filters['location']);
                $query->where(function ($search) use ($location) {
                    $search->where('facility_location', 'like', "%{$location}%")
                        ->orWhere('facility_address', 'like', "%{$location}%");
                });
            })
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters) {
                $term = trim($filters['q']);
                $query->where(function ($search) use ($term) {
                    $search->where('facility_name', 'like', "%{$term}%")
                        ->orWhere('facility_location', 'like', "%{$term}%")
                        ->orWhere('facility_address', 'like', "%{$term}%")
                        ->orWhereHas('serviceProvider.verifiedUser.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$term}%"));
                });
            })
            ->when(isset($filters['service_type']), fn ($query) => $query->whereHas('serviceProvider', fn ($providerQuery) => $providerQuery
                ->whereRaw('LOWER(TRIM(service_type)) = ?', [mb_strtolower(trim($filters['service_type']))])))
            ->when(isset($filters['category']), fn ($query) => $query->whereHas('serviceProvider', fn ($providerQuery) => $providerQuery
                ->whereIn(DB::raw('LOWER(TRIM(service_type))'), $this->categoryValues($filters['category']))))
            ->orderBy('facility_name')
            ->paginate($filters['per_page'] ?? 15);

        $this->attachFacilityImageUrls($facilities->getCollection(), $request);

        return response()->json($facilities);
    }

    public function showFacility(Request $request, int $facility): JsonResponse
    {
        $record = $this->eligibleFacilities()
            ->with($this->facilityRelations())
            ->findOrFail($facility);

        $this->attachFacilityImageUrls(collect([$record]), $request);

        return response()->json(['data' => $record]);
    }

    public function providers(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'location' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', Rule::in(['workshop', 'spare_parts'])],
            'service_type' => ['sometimes', 'string', 'max:50'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        $providers = $this->eligibleProviders()
            ->with([
                'verifiedUser:user_id,request_status',
                'verifiedUser.user:id,name,phone',
                'facilities' => fn ($facilityQuery) => $facilityQuery
                    ->where('review_status', 'approved')
                    ->select(['facility_id', 'facility_name', 'facility_city', 'facility_address', 'facility_location', 'business_category', 'facility_image_path', 'user_id']),
            ])
            ->withCount(['facilities as approved_facilities_count' => fn ($facilityQuery) => $facilityQuery
                ->where('review_status', 'approved')])
            ->withAvg('ratings as rating_average', 'number_of_stars')
            ->withCount('ratings')
            ->when(isset($filters['q']) && trim($filters['q']) !== '', function ($query) use ($filters) {
                $term = trim($filters['q']);
                $query->where(function ($search) use ($term) {
                    $search->where('service_type', 'like', "%{$term}%")
                        ->orWhereHas('verifiedUser.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('facilities', fn ($facilityQuery) => $facilityQuery
                            ->where('review_status', 'approved')
                            ->where(function ($details) use ($term) {
                                $details->where('facility_name', 'like', "%{$term}%")
                                    ->orWhere('facility_address', 'like', "%{$term}%")
                                    ->orWhere('facility_location', 'like', "%{$term}%");
                            }));
                });
            })
            ->when(isset($filters['location']) && trim($filters['location']) !== '', function ($query) use ($filters) {
                $location = trim($filters['location']);
                $query->whereHas('facilities', fn ($facilityQuery) => $facilityQuery
                    ->where('review_status', 'approved')
                    ->where(function ($search) use ($location) {
                        $search->where('facility_location', 'like', "%{$location}%")
                            ->orWhere('facility_address', 'like', "%{$location}%");
                    }));
            })
            ->when(isset($filters['service_type']), fn ($query) => $query->whereRaw('LOWER(TRIM(service_type)) = ?', [mb_strtolower(trim($filters['service_type']))]))
            ->when(isset($filters['category']), fn ($query) => $query->whereIn(DB::raw('LOWER(TRIM(service_type))'), $this->categoryValues($filters['category'])))
            ->orderBy('user_id')
            ->paginate($filters['per_page'] ?? 15);

        $providers->getCollection()->each(fn (ServiceProvider $provider) =>
            $this->attachFacilityImageUrls($provider->facilities, $request));

        return response()->json($providers);
    }

    public function showProvider(int $provider): JsonResponse
    {
        $record = $this->eligibleProviders()
            ->with([
                'verifiedUser:user_id,request_status',
                'verifiedUser.user:id,name,phone',
                'facilities' => fn ($facilityQuery) => $facilityQuery
                    ->where('review_status', 'approved')
                    ->select(['facility_id', 'facility_name', 'facility_city', 'facility_address', 'facility_location', 'business_category', 'facility_image_path', 'user_id']),
            ])
            ->withCount(['facilities as approved_facilities_count' => fn ($facilityQuery) => $facilityQuery
                ->where('review_status', 'approved')])
            ->withAvg('ratings as rating_average', 'number_of_stars')
            ->withCount('ratings')
            ->findOrFail($provider);

        $this->attachFacilityImageUrls($record->facilities, request());

        return response()->json(['data' => $record]);
    }

    public function facilityImage(int $facility): BinaryFileResponse
    {
        $record = $this->eligibleFacilities()->findOrFail($facility);
        $path = (string) $record->facility_image_path;
        abort_unless($path !== '', 404);
        abort_if(str_contains($path, '..'), 404);

        foreach (['local', 'public'] as $diskName) {
            $disk = Storage::disk($diskName);
            if (! $disk->exists($path)) {
                continue;
            }

            $absolutePath = $disk->path($path);
            $mime = @getimagesize($absolutePath)['mime'] ?? null;
            abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true), 404);

            return response()->file($absolutePath, [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        abort(404);
    }

    private function attachFacilityImageUrls($facilities, Request $request): void
    {
        foreach ($facilities as $facility) {
            if ($this->facilityImageExists((string) $facility->facility_image_path)) {
                $facility->setAttribute(
                    'image_url',
                    $request->getSchemeAndHttpHost().'/api/customer/v1/facilities/'.$facility->facility_id.'/image'
                );
            }
            $facility->makeHidden('facility_image_path');
        }
    }

    private function facilityImageExists(string $path): bool
    {
        if ($path === '' || str_contains($path, '..')) {
            return false;
        }

        foreach (['local', 'public'] as $diskName) {
            if (Storage::disk($diskName)->exists($path)) {
                return true;
            }
        }

        return false;
    }

    private function eligibleFacilities()
    {
        return Facility::query()
            ->select(['facility_id', 'facility_name', 'facility_city', 'facility_address', 'facility_location', 'business_category', 'facility_image_path', 'user_id'])
            ->where('review_status', 'approved')
            ->whereHas('serviceProvider', fn ($providerQuery) => $providerQuery
                ->where('service_provider_status', 'active')
                ->whereHas('verifiedUser', fn ($verifiedQuery) => $verifiedQuery->where('request_status', 'approved')));
    }

    private function eligibleProviders()
    {
        return ServiceProvider::query()
            ->select(['user_id', 'service_provider_status', 'service_type', 'provider_subtype'])
            ->where('service_provider_status', 'active')
            ->whereHas('verifiedUser', fn ($verifiedQuery) => $verifiedQuery->where('request_status', 'approved'))
            ->whereHas('facilities', fn ($facilityQuery) => $facilityQuery->where('review_status', 'approved'));
    }

    private function facilityRelations(): array
    {
        return [
            'serviceProvider:user_id,service_provider_status,service_type,provider_subtype',
            'serviceProvider.verifiedUser:user_id,request_status',
            'serviceProvider.verifiedUser.user:id,name,phone',
        ];
    }

    private function categoryValues(string $category): array
    {
        return $category === 'workshop'
            ? ['workshop', 'workshops', 'workshop_owner', 'maintenance', 'ورشة', 'ورشة صيانة', 'صاحب ورشة']
            : ['spare_parts', 'parts', 'parts_provider', 'spare_parts_provider', 'قطع غيار', 'صاحب قطع غيار'];
    }
}
