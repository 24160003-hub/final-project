<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\FacilityDocument;
use App\Models\Notification;
use App\Models\Rating;
use App\Models\ServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ServiceProviderFacilityController extends Controller
{
    public function providerRatings(Request $request): JsonResponse
    {
        $providerId = (int) $request->user()->id;
        $ratings = Rating::query()->where('service_provider_id', $providerId)
            ->with('customer.user:id,name')
            ->orderByDesc('rating_date')->orderByDesc('rating_id')->paginate(20);

        return response()->json(['data' => [
            'average' => round((float) ($ratings->total() ? Rating::where('service_provider_id', $providerId)->avg('number_of_stars') : 0), 1),
            'count' => $ratings->total(),
            'ratings' => $ratings->getCollection()->map(fn (Rating $rating) => [
                'id' => $rating->rating_id,
                'name' => $rating->customer?->user?->name ?? 'عميل',
                'stars' => $rating->number_of_stars,
                'comment' => $rating->comment,
                'date' => $rating->rating_date?->toDateString(),
            ]),
            'next_page_url' => $ratings->nextPageUrl(),
        ]]);
    }

    public function ratePlatform(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'number_of_stars' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);
        $rating = Rating::query()->create([
            'rating_type' => 'platform',
            'number_of_stars' => $validated['number_of_stars'],
            'rating_date' => now()->toDateString(),
            'comment' => $validated['comment'] ?? null,
            'customer_id' => null,
            'reviewer_user_id' => $request->user()->id,
        ]);

        return response()->json(['message' => 'شكرًا لك، تم إرسال تقييم المنصة.', 'data' => ['id' => $rating->rating_id]], 201);
    }

    private const DOCUMENT_TYPES = [
        'identity',
        'commercial_register',
        'activity_license',
        'premises_proof',
    ];

    public function index(Request $request): JsonResponse
    {
        $provider = $this->providerFor($request);
        $facilities = $provider->facilities()
            ->with('documents')
            ->orderByDesc('facility_id')
            ->get();

        return response()->json([
            'data' => ['branches' => $facilities->map(
                fn (Facility $facility): array => $this->branchPayload($facility, $request)
            )->values()],
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $provider = $this->providerFor($request);
        $notifications = Notification::query()
            ->whereHas('users', fn ($query) => $query->where('users.id', $provider->user_id))
            ->orderByDesc('notification_time')
            ->orderByDesc('notification_id')
            ->limit(100)
            ->get()
            ->filter(fn (Notification $notification): bool => $this->notificationIsEnabled(
                $notification,
                $provider->notification_preferences ?? [
                    'reviews' => true,
                    'account' => true,
                    'offers' => false,
                ]
            ))
            ->map(function (Notification $notification): array {
                $target = null;
                if ($notification->notification_type === 'facility_review_result'
                    && preg_match('/\(رقم الفرع ([0-9]+)\)/u', $notification->content, $matches)) {
                    $target = [
                        'type' => 'facility',
                        'id' => (int) $matches[1],
                    ];
                }

                return [
                    'id' => (int) $notification->notification_id,
                    'title' => $notification->notification_title,
                    'message' => $notification->content,
                    'type' => $notification->notification_type,
                    'time' => $notification->notification_time?->toIso8601String(),
                    'target' => $target,
                ];
            });

        return response()->json([
            'data' => ['notifications' => $notifications],
        ]);
    }

    private function notificationIsEnabled(Notification $notification, array $preferences): bool
    {
        $category = match ($notification->notification_type) {
            'rating', 'new_rating', 'service_provider_rating' => 'reviews',
            'offer', 'promotion' => 'offers',
            'verification', 'facility_review_result', 'service_review' => 'account',
            default => null,
        };

        return $category === null || ($preferences[$category] ?? true) === true;
    }

    public function store(Request $request): JsonResponse
    {
        $provider = $this->providerFor($request);
        $this->normalizeBranchPhone($request);
        $validated = $this->validateBranch($request, true);
        $this->validateAggregateUploadSize($request);
        $storedPaths = [];

        try {
            $facility = DB::transaction(function () use (
                $provider,
                $request,
                $validated,
                &$storedPaths
            ): Facility {
                $facility = $provider->facilities()->create([
                    'facility_name' => $validated['name'],
                    'facility_city' => $validated['city'],
                    'facility_address' => $validated['address'],
                    'facility_location' => $validated['latitude'].','.$validated['longitude'],
                    'commercial_registration_number' => $validated['commercial_registration_number'],
                    'facility_phone' => $validated['phone'],
                    'license_number' => $validated['license_number'],
                    'review_status' => 'pending',
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                ]);

                $imagePath = $this->storeUpload($request->file('image'), $storedPaths);
                $facility->update(['facility_image_path' => $imagePath]);

                foreach (self::DOCUMENT_TYPES as $type) {
                    $file = $request->file('documents.'.$type);
                    $path = $this->storeUpload($file, $storedPaths);
                    $facility->documents()->create([
                        'document_type' => $type,
                        'document_link' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'submission_date' => now()->toDateString(),
                    ]);
                }

                $this->notifyAdminsOfNewBranch($facility, $provider->user_id);

                return $facility;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return response()->json([
            'message' => 'تم إرسال الفرع للمراجعة بنجاح.',
            'data' => ['branch' => $this->branchPayload(
                $facility->load('documents'),
                $request
            )],
        ], 201);
    }

    public function show(Request $request, int $facilityId): JsonResponse
    {
        $facility = $this->ownedFacility(
            $this->providerFor($request),
            $facilityId
        )->load('documents');

        return response()->json([
            'data' => ['branch' => $this->branchPayload($facility, $request)],
        ]);
    }

    public function updateAvailability(Request $request, int $facilityId): JsonResponse
    {
        $validated = $request->validate([
            'is_available' => ['required', 'boolean'],
        ]);
        $facility = $this->ownedFacility($this->providerFor($request), $facilityId);

        abort_unless($facility->review_status === 'approved', 403, 'لا يمكن تغيير توفر فرع غير معتمد.');

        $facility->is_available = $validated['is_available'];
        $facility->save();

        return response()->json([
            'message' => 'تم تحديث حالة توفر الفرع.',
            'data' => ['id' => $facility->facility_id, 'is_available' => (bool) $facility->is_available],
        ]);
    }

    public function update(Request $request, int $facilityId): JsonResponse
    {
        $provider = $this->providerFor($request);
        $facility = $this->ownedFacility($provider, $facilityId);
        $this->normalizeBranchPhone($request);
        $validated = $this->validateBranch($request, false, $facility);
        $this->validateAggregateUploadSize($request);
        $newPaths = [];
        $oldPaths = [];

        try {
            DB::transaction(function () use (
                $request,
                $facility,
                $validated,
                &$newPaths,
                &$oldPaths
            ): void {
                $changes = [];
                foreach ([
                    'name' => 'facility_name',
                    'city' => 'facility_city',
                    'address' => 'facility_address',
                    'phone' => 'facility_phone',
                    'commercial_registration_number' => 'commercial_registration_number',
                    'license_number' => 'license_number',
                ] as $input => $column) {
                    if (array_key_exists($input, $validated)) {
                        $changes[$column] = $validated[$input];
                    }
                }

                if (array_key_exists('latitude', $validated)
                    && array_key_exists('longitude', $validated)) {
                    $changes['facility_location'] =
                        $validated['latitude'].','.$validated['longitude'];
                }

                $hasUploads = $request->hasFile('image');
                foreach (self::DOCUMENT_TYPES as $type) {
                    $hasUploads = $hasUploads || $request->hasFile('documents.'.$type);
                }

                if ($changes !== [] || $hasUploads) {
                    $changes['review_status'] = 'pending';
                    $changes['rejection_reason'] = null;
                    $changes['reviewed_at'] = null;
                }

                if ($request->hasFile('image')) {
                    if ($facility->facility_image_path) {
                        $oldPaths[] = $facility->facility_image_path;
                    }
                    $changes['facility_image_path'] = $this->storeUpload(
                        $request->file('image'),
                        $newPaths
                    );
                }

                $facility->fill($changes)->save();

                foreach (self::DOCUMENT_TYPES as $type) {
                    $file = $request->file('documents.'.$type);
                    if (! $file) {
                        continue;
                    }

                    $document = $facility->documents()
                        ->where('document_type', $type)
                        ->first();
                    if ($document) {
                        $oldPaths[] = $document->document_link;
                    }

                    $path = $this->storeUpload($file, $newPaths);
                    $facility->documents()->updateOrCreate(
                        ['document_type' => $type],
                        [
                            'document_link' => $path,
                            'original_name' => $file->getClientOriginalName(),
                            'submission_date' => now()->toDateString(),
                        ]
                    );
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPaths);
            throw $exception;
        }

        Storage::disk('local')->delete($oldPaths);

        return response()->json([
            'message' => 'تم تحديث بيانات الفرع وإرساله للمراجعة.',
            'data' => ['branch' => $this->branchPayload(
                $facility->fresh()->load('documents'),
                $request
            )],
        ]);
    }

    public function destroy(Request $request, int $facilityId): JsonResponse
    {
        $provider = $this->providerFor($request);
        $facility = $this->ownedFacility($provider, $facilityId)->load('documents');
        $paths = $facility->documents->pluck('document_link')->all();
        if ($facility->facility_image_path) {
            $paths[] = $facility->facility_image_path;
        }

        DB::transaction(function () use ($facility): void {
            $facility->documents()->delete();
            $facility->delete();
        });
        Storage::disk('local')->delete($paths);

        return response()->json(['message' => 'تم حذف الفرع.']);
    }

    public function image(Request $request, int $facilityId): BinaryFileResponse
    {
        $provider = $this->providerFor($request);
        $facility = $this->ownedFacility($provider, $facilityId);
        abort_unless($facility->facility_image_path, 404);

        return $this->storedFileResponse($facility->facility_image_path);
    }

    public function document(Request $request, int $facilityId, int $documentId): BinaryFileResponse
    {
        $provider = $this->providerFor($request);
        $facility = $this->ownedFacility($provider, $facilityId);
        $document = $facility->documents()
            ->whereKey($documentId)
            ->firstOrFail();
        return $this->storedFileResponse(
            $document->document_link,
            $document->original_name
        );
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
            'صلاحية رمز الدخول لا تسمح بإدارة الفروع.'
        );

        $provider = ServiceProvider::query()
            ->with('verifiedUser')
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

    private function ownedFacility(ServiceProvider $provider, int $facilityId): Facility
    {
        return $provider->facilities()->whereKey($facilityId)->firstOrFail();
    }

    private function notifyAdminsOfNewBranch(Facility $facility, int $providerId): void
    {
        $adminIds = DB::table('admins')->orderBy('admin_id')->pluck('admin_id')->all();
        if ($adminIds === []) {
            return;
        }

        $title = 'طلب مراجعة فرع #'.$facility->facility_id;
        $exists = Notification::query()
            ->where('notification_type', 'branch_review')
            ->where('notification_title', $title)
            ->exists();
        if ($exists) {
            return;
        }

        $providerName = (string) DB::table('users')
            ->where('id', $providerId)
            ->value('name');

        $notification = Notification::query()->create([
            'notification_title' => $title,
            'content' => 'مزود الخدمة: '.$providerName
                .' | الفرع: '.$facility->facility_name
                .' | النوع: طلب مراجعة فرع',
            'notification_type' => 'branch_review',
            'notification_time' => now(),
        ]);
        $notification->users()->sync($adminIds);
    }

    private function validateBranch(
        Request $request,
        bool $creating,
        ?Facility $facility = null
    ): array {
        $required = $creating ? ['required'] : ['sometimes', 'required'];
        $optional = $creating ? ['required'] : ['sometimes'];
        $registrationRule = Rule::unique(
            'facilities',
            'commercial_registration_number'
        );
        if ($facility) {
            $registrationRule->ignore($facility->facility_id, 'facility_id');
        }

        $rules = [
            'name' => [...$required, 'string', 'max:255'],
            'city' => [...$required, 'string', 'max:255'],
            'address' => [...$required, 'string', 'max:255'],
            'phone' => [
                ...$required,
                'string',
                'max:30',
                'regex:/^\+9677[0-9]{8}$/',
            ],
            'commercial_registration_number' => [
                ...$required, 'string', 'max:255', $registrationRule,
            ],
            'license_number' => [...$required, 'string', 'max:100'],
            'latitude' => [...$optional, 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => [...$optional, 'numeric', 'between:-180,180', 'required_with:latitude'],
            'image' => [...($creating ? ['required'] : ['sometimes']), 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        foreach (self::DOCUMENT_TYPES as $type) {
            $rules['documents.'.$type] = [
                ...($creating ? ['required'] : ['sometimes']),
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:2048',
            ];
        }

        return $request->validate($rules, [
            'commercial_registration_number.unique' => 'رقم السجل التجاري مستخدم في فرع آخر.',
            'phone.regex' => 'أدخل رقم هاتف يمني صحيحاً يبدأ بـ 7 ويتكون من 9 أرقام، مثل 777123456 أو +967777123456.',
            'documents.*.required' => 'يجب إرفاق جميع وثائق الفرع المطلوبة.',
            'image.required' => 'صورة الفرع مطلوبة.',
            'image.max' => 'يجب ألا يتجاوز حجم صورة الفرع 2 ميجابايت.',
        ]);
    }

    private function normalizeBranchPhone(Request $request): void
    {
        if (! $request->exists('phone') || ! is_string($request->input('phone'))) {
            return;
        }

        $phone = trim($request->input('phone'));
        // Permit common visual separators, but reject letters and misplaced/multiple plus signs.
        if (! preg_match('/^\+?[0-9][0-9\s().-]*$/', $phone)) {
            return;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '967')) {
            $digits = substr($digits, 3);
        }
        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (preg_match('/^7[0-9]{8}$/', $digits)) {
            $request->merge(['phone' => '+967'.$digits]);
        }
    }

    private function validateAggregateUploadSize(Request $request): void
    {
        $files = $request->allFiles();
        $totalBytes = $this->sumFileBytes($files);
        abort_if(
            $totalBytes > 7 * 1024 * 1024,
            422,
            'إجمالي حجم ملفات الفرع يجب ألا يتجاوز 7 ميجابايت.'
        );
    }

    private function sumFileBytes(mixed $value): int
    {
        if ($value instanceof UploadedFile) {
            return (int) $value->getSize();
        }
        if (! is_array($value)) {
            return 0;
        }

        return array_sum(array_map($this->sumFileBytes(...), $value));
    }

    private function storeUpload(UploadedFile $file, array &$storedPaths): string
    {
        $path = $file->store('provider-facilities', 'local');
        if (! $path) {
            throw new \RuntimeException('تعذر تخزين أحد ملفات الفرع.');
        }
        $storedPaths[] = $path;

        return $path;
    }

    private function storedFileResponse(
        string $storedPath,
        ?string $downloadName = null
    ): BinaryFileResponse {
        $resolved = $this->resolveStoredFile($storedPath);
        if ($resolved !== null) {
            [$disk, $candidate] = $resolved;
            $absolutePath = Storage::disk($disk)->path($candidate);
            $mimeType = $this->detectStoredMimeType($absolutePath);
            $inlineTypes = [
                'application/pdf',
                'image/jpeg',
                'image/png',
                'image/gif',
                'image/webp',
                'image/bmp',
            ];
            $disposition = in_array(strtolower($mimeType), $inlineTypes, true)
                ? 'inline'
                : 'attachment';
            $name = basename(str_replace('\\', '/', $downloadName ?: $candidate));
            $name = preg_replace('/[\\x00-\\x1F\\x7F]/u', '_', $name) ?: basename($candidate);

            $response = new BinaryFileResponse($absolutePath, 200, [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]);
            $response->setContentDisposition($disposition, $name);

            return $response;
        }

        abort(404, 'ملف الفرع غير موجود.');
    }

    private function detectStoredMimeType(string $absolutePath): string
    {
        $image = @getimagesize($absolutePath);
        if (is_array($image) && is_string($image['mime'] ?? null)) {
            return strtolower($image['mime']);
        }

        $handle = @fopen($absolutePath, 'rb');
        if ($handle !== false) {
            $header = fread($handle, 1024);
            fclose($handle);
            if (is_string($header) && preg_match('/%PDF-\\d\\.\\d/', $header) === 1) {
                return 'application/pdf';
            }
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($absolutePath);

        return is_string($mimeType) ? strtolower($mimeType) : 'application/octet-stream';
    }

    /** Resolve current relative paths and known legacy public/private prefixes. */
    private function resolveStoredFile(string $storedPath): ?array
    {
        $path = str_replace('\\', '/', trim($storedPath));
        $urlPath = parse_url($path, PHP_URL_PATH);
        if (is_string($urlPath) && $urlPath !== '') {
            $path = $urlPath;
        }

        // Old database rows may contain absolute Unix or Windows storage paths.
        if (preg_match('~(?:^|/)storage/app/(?:public|private)/(.+)$~i', $path, $matches)) {
            $path = $matches[1];
        } elseif (preg_match('~(?:^|/)storage/(.+)$~i', $path, $matches)) {
            $path = $matches[1];
        }

        $candidates = [ltrim($path, '/')];
        $prefixes = ['storage/', 'app/public/', 'app/private/', 'public/', 'private/'];
        for ($index = 0; $index < count($candidates); $index++) {
            $candidate = $candidates[$index];
            foreach ($prefixes as $prefix) {
                if (str_starts_with($candidate, $prefix)) {
                    $stripped = substr($candidate, strlen($prefix));
                    if ($stripped !== '' && ! in_array($stripped, $candidates, true)) {
                        $candidates[] = $stripped;
                    }
                }
            }
        }

        foreach ($candidates as $candidate) {
            if ($candidate === '' || in_array('..', explode('/', $candidate), true)) {
                continue;
            }
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($candidate)) {
                    return [$disk, $candidate];
                }
            }
        }

        return null;
    }

    private function branchPayload(Facility $facility, Request $request): array
    {
        $coordinates = explode(',', (string) $facility->facility_location, 2);
        $imageEndpoint = $facility->facility_image_path
            ? 'auth/service-provider/facilities/'.$facility->facility_id.'/image'
            : null;

        return [
            'id' => $facility->facility_id,
            'name' => $facility->facility_name,
            'city' => $facility->facility_city,
            'address' => $facility->facility_address,
            'category' => $facility->business_category,
            'phone' => $facility->facility_phone,
            'commercial_registration_number' => $facility->commercial_registration_number,
            'license_number' => $facility->license_number,
            'latitude' => is_numeric($coordinates[0] ?? null) ? (float) $coordinates[0] : null,
            'longitude' => is_numeric($coordinates[1] ?? null) ? (float) $coordinates[1] : null,
            'review_status' => $facility->review_status,
            'is_available' => (bool) ($facility->is_available ?? true),
            'rejection_reason' => $facility->rejection_reason,
            'reviewed_at' => $facility->reviewed_at,
            // Relative endpoint remains the authenticated Flutter request path.
            'image_endpoint' => $imageEndpoint,
            // Absolute URL uses the host that actually called this API (LAN IP on device).
            'image_url' => $imageEndpoint
                ? rtrim($request->getSchemeAndHttpHost(), '/').'/api/'.$imageEndpoint
                : null,
            'documents' => $facility->documents->map(function (FacilityDocument $document) use ($facility): array {
                $storedFile = $this->resolveStoredFile($document->document_link);

                return [
                    'id' => $document->facility_document_id,
                    'type' => $document->document_type,
                    'name' => $document->original_name,
                    'size' => $storedFile
                        ? Storage::disk($storedFile[0])->size($storedFile[1])
                        : 0,
                    'submission_date' => $document->submission_date?->toDateString(),
                    'download_endpoint' => 'auth/service-provider/facilities/'
                        .$facility->facility_id.'/documents/'.$document->facility_document_id,
                ];
            })->values(),
        ];
    }
}
