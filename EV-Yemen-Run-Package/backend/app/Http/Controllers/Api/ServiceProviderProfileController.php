<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\ServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ServiceProviderProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $provider = $this->providerFor($request);

        return response()->json(['data' => [
            'profile' => $this->profilePayload($provider),
        ]]);
    }

    public function image(Request $request)
    {
        $this->providerFor($request);
        $path = $request->user()->profile_image_path;
        $disk = Storage::disk('public');
        abort_unless($path && $disk->exists($path), 404);

        return response()->file($disk->path($path));
    }

    public function update(Request $request): JsonResponse
    {
        $provider = $this->providerFor($request);
        $user = $request->user();
        $validated = $request->validate([
            'profile_image' => ['sometimes', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'facility_id' => ['sometimes', 'required', 'integer'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes', 'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => [
                'sometimes', 'required', 'string', 'max:30',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'business_name' => ['sometimes', 'required', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:255'],
            'address' => ['sometimes', 'required', 'string', 'max:255'],
            'commercial_registration_number' => [
                'sometimes', 'nullable', 'string', 'max:255',
                Rule::unique('facilities', 'commercial_registration_number')
                    ->ignore((int) ($request->input('facility_id') ?? $provider->facilities()->value('facility_id')), 'facility_id'),
            ],
            'category' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => [
                'sometimes', 'required_with:longitude', 'numeric', 'between:-90,90',
            ],
            'longitude' => [
                'sometimes', 'required_with:latitude', 'numeric', 'between:-180,180',
            ],
        ]);
        $facility = isset($validated['facility_id'])
            ? $provider->facilities()->whereKey($validated['facility_id'])->first()
            : $provider->facilities()->first();

        abort_if(isset($validated['facility_id']) && ! $facility, 404);

        if (! $facility) {
            return response()->json([
                'message' => 'بيانات المنشأة غير مكتملة.',
                'code' => 'provider_facility_missing',
            ], 409);
        }

        $imagePath = $request->hasFile('profile_image')
            ? $request->file('profile_image')->store('profile-images', 'public')
            : null;

        DB::transaction(function () use ($user, $facility, $validated, $imagePath): void {
            if ($imagePath !== null) {
                $user->profile_image_path = $imagePath;
            }
            $user->fill(array_intersect_key($validated, array_flip([
                'name', 'email', 'phone',
            ])))->save();

            $facility->fill([
                'facility_name' => $validated['business_name'] ?? $facility->facility_name,
                'facility_city' => array_key_exists('city', $validated)
                    ? $validated['city']
                    : $facility->facility_city,
                'facility_address' => $validated['address'] ?? $facility->facility_address,
                'commercial_registration_number' => array_key_exists(
                    'commercial_registration_number',
                    $validated
                )
                    ? $validated['commercial_registration_number']
                    : $facility->commercial_registration_number,
                'business_category' => array_key_exists('category', $validated)
                    ? $validated['category']
                    : $facility->business_category,
                'facility_location' => array_key_exists('latitude', $validated)
                    && array_key_exists('longitude', $validated)
                    ? $validated['latitude'].','.$validated['longitude']
                    : $facility->facility_location,
            ])->save();
        });

        $provider->load('verifiedUser', 'facilities');

        return response()->json([
            'message' => 'تم تحديث الملف الشخصي بنجاح.',
            'data' => ['profile' => $this->profilePayload($provider, $facility)],
        ]);
    }

    private function providerFor(Request $request): ServiceProvider
    {
        $user = $request->user();

        abort_unless(
            $user && $user->user_type === 'service_provider',
            403,
            'هذا الحساب ليس حساب مزود خدمة.'
        );
        abort_unless($user->isActive(), 403, 'الحساب غير نشط.');
        abort_unless(
            $user->currentAccessToken()?->can('service-provider') === true,
            403,
            'صلاحية رمز الدخول لا تسمح باستخدام ملف مزود الخدمة.'
        );

        $provider = ServiceProvider::query()
            ->with(['verifiedUser', 'facilities'])
            ->find($user->id);

        abort_unless($provider, 403, 'بيانات مزود الخدمة غير مكتملة.');
        abort_unless($provider->service_provider_status === 'active', 403, 'الحساب غير نشط.');
        abort_unless(
            $provider->verifiedUser?->request_status === 'approved',
            403,
            'حساب مزود الخدمة غير معتمد حالياً.'
        );

        return $provider;
    }

    private function profilePayload(ServiceProvider $provider, ?Facility $selectedFacility = null): array
    {
        $user = $provider->verifiedUser?->user;
        $facility = $selectedFacility ?? $provider->facilities->first();

        return [
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => 'service_provider',
                'profile_image_url' => $user->profile_image_path
                    ? request()->getSchemeAndHttpHost().'/storage/'.$user->profile_image_path
                    : null,
            ] : null,
            'service_type' => $provider->service_type,
            'provider_subtype' => $provider->provider_subtype,
            'service_provider_status' => $provider->service_provider_status,
            'is_available' => (bool) $provider->is_available,
            'verification_status' => $provider->verifiedUser?->request_status,
            'facility' => $facility ? [
                'id' => $facility->facility_id,
                'name' => $facility->facility_name,
                'city' => $facility->facility_city,
                'address' => $facility->facility_address,
                'location' => $facility->facility_location,
                'category' => $facility->business_category,
                'commercial_registration_number' => $facility->commercial_registration_number,
                'review_status' => $facility->review_status,
            ] : null,
        ];
    }
}
