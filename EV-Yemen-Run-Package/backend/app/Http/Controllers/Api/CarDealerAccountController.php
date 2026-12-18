<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CarDealer;
use App\Models\Document;
use App\Models\Notification;
use App\Models\Rating;
use App\Models\Showroom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use RuntimeException;
use Throwable;
use Illuminate\Validation\Rule;
use Illuminate\Http\UploadedFile;

class CarDealerAccountController extends Controller
{
    private const DEFAULT_PREFERENCES = [
        'orders' => true, 'messages' => true, 'account' => true, 'offers' => false,
        'push' => true, 'email' => false,
    ];

    public function profile(Request $request): JsonResponse
    {
        $dealer = $this->dealer($request);
        $user = $request->user();
        $showroom = $dealer->showrooms()->orderBy('showroom_id')->first();
        $currentDocuments = Document::query()->where('user_id', $user->id)
            ->whereIn('document_type', ['identity', 'commercial_register', 'agency_license', 'premises_proof'])
            ->orderByDesc('document_id')->get()->unique('document_type')->keyBy('document_type')
            ->map(fn (Document $document): array => [
                'id' => (int) $document->document_id,
                'name' => $document->original_name ?: basename($document->document_link),
            ]);

        return response()->json(['data' => [
            'user' => [
                'id' => (int) $user->id, 'name' => $user->name, 'email' => $user->email,
                'phone' => $user->phone, 'role' => 'car_dealer',
                'email_verified' => $user->email_verified_at !== null,
                'verification_status' => $dealer->verifiedUser?->request_status,
            ],
            'showroom' => $showroom ? $this->showroomPayload($showroom) : null,
            'showrooms' => $dealer->showrooms()->orderBy('showroom_id')->get()
                ->map(fn (Showroom $item): array => $this->showroomPayload($item))->values(),
            'documents' => $currentDocuments,
        ]]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $dealer = $this->dealer($request);
        $request->validate(['showroom_id' => ['sometimes', 'integer']]);
        $showroomQuery = $dealer->showrooms();
        if ($request->filled('showroom_id')) {
            $showroomQuery->whereKey((int) $request->input('showroom_id'));
        } elseif ($dealer->showrooms()->count() > 1) {
            return response()->json([
                'message' => 'اختر الفرع المطلوب تعديله أولاً.',
                'errors' => ['showroom_id' => ['اختر الفرع المطلوب تعديله أولاً.']],
            ], 422);
        }
        $showroom = $showroomQuery->orderBy('showroom_id')->firstOrFail();
        if ($request->filled('phone')) {
            $normalizedPhone = $this->normalizeYemenPhone((string) $request->input('phone'));
            if ($normalizedPhone !== null) $request->merge(['phone' => $normalizedPhone]);
        }
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', 'max:20', 'regex:/^\+9677[0-9]{8}$/', Rule::unique('users', 'phone')->ignore($request->user()->id)],
            'showroom_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'showroom_name' => ['sometimes', 'required', 'string', 'max:255'],
            'commercial_registration_number' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('showrooms', 'commercial_registration_number')->ignore($showroom->showroom_id, 'showroom_id')],
            'showroom_location' => ['sometimes', 'required', 'string', 'max:255'],
            'showroom_address' => ['sometimes', 'required', 'string', 'max:255'],
            'image' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        DB::transaction(function () use ($request, $showroom, $validated): void {
            $userFields = array_intersect_key($validated, array_flip(['name', 'phone']));
            if ($userFields !== []) $request->user()->fill($userFields)->save();
            $showroomFields = array_intersect_key($validated, array_flip([
                'showroom_name', 'commercial_registration_number', 'showroom_location', 'showroom_address',
                'showroom_phone',
            ]));
            $this->storeShowroomUploads($request, $showroom);
            if ($showroomFields !== []) {
                $wasPending = $showroom->review_status === 'pending';
                $showroom->fill($showroomFields);
                $showroom->review_status = 'pending';
                $showroom->rejection_reason = null;
                $showroom->reviewed_at = null;
                $showroom->save();
                if (! $wasPending) $this->notifyAdminsOfShowroom($showroom);
            }
        });

        return $this->profile($request);
    }

    public function showrooms(Request $request): JsonResponse
    {
        $dealer = $this->dealer($request);
        return response()->json(['data' => ['showrooms' => $dealer->showrooms()
            ->orderBy('showroom_id')->get()->map(fn (Showroom $item): array => $this->showroomPayload($item))->values()]]);
    }

    public function createShowroom(Request $request): JsonResponse
    {
        $dealer = $this->dealer($request);
        $validated = $request->validate([
            'showroom_name' => ['required', 'string', 'max:255'],
            'commercial_registration_number' => ['required', 'string', 'max:255', 'unique:showrooms,commercial_registration_number'],
            'showroom_location' => ['required', 'string', 'max:255'],
            'showroom_address' => ['required', 'string', 'max:255'],
            'showroom_phone' => ['nullable', 'string', 'max:30'],
            'license_number' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'image' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'documents' => ['sometimes', 'array'],
            'documents.identity' => ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.commercial_register' => ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.activity_license' => ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.premises_proof' => ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $showroom = DB::transaction(function () use ($dealer, $validated, $request): Showroom {
            $showroom = $dealer->showrooms()->create(collect($validated)->except(['image', 'documents'])->all());
            $showroom->review_status = 'pending';
            $this->storeShowroomUploads($request, $showroom);
            $showroom->save();
            $this->notifyAdminsOfShowroom($showroom);
            return $showroom;
        });
        return response()->json(['message' => 'تم إرسال الفرع لمراجعة الإدارة.', 'data' => $this->showroomPayload($showroom)], 201);
    }

    public function updateShowroom(Request $request, int $showroomId): JsonResponse
    {
        $dealer = $this->dealer($request);
        $showroom = $dealer->showrooms()->whereKey($showroomId)->firstOrFail();
        $validated = $request->validate([
            'showroom_name' => ['sometimes', 'required', 'string', 'max:255'],
            'commercial_registration_number' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('showrooms', 'commercial_registration_number')->ignore($showroomId, 'showroom_id')],
            'showroom_location' => ['sometimes', 'required', 'string', 'max:255'],
            'showroom_address' => ['sometimes', 'required', 'string', 'max:255'],
            'showroom_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'license_number' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'image' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'documents' => ['sometimes', 'array'],
            'documents.identity' => ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.commercial_register' => ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.activity_license' => ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'documents.premises_proof' => ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $wasPending = $showroom->review_status === 'pending';
        $showroom->fill(collect($validated)->except(['image', 'documents'])->all());
        $this->storeShowroomUploads($request, $showroom);
        $showroom->review_status = 'pending';
        $showroom->rejection_reason = null;
        $showroom->reviewed_at = null;
        $showroom->save();
        if (! $wasPending) $this->notifyAdminsOfShowroom($showroom);
        return response()->json(['message' => 'تم تحديث الفرع وإرساله للمراجعة.', 'data' => $this->showroomPayload($showroom)]);
    }

    public function updateShowroomAvailability(Request $request, int $showroomId): JsonResponse
    {
        $dealer = $this->dealer($request);
        $showroom = $dealer->showrooms()->whereKey($showroomId)->firstOrFail();
        $validated = $request->validate(['is_available' => ['required', 'boolean']]);
        abort_unless($showroom->review_status === 'approved', 409, 'لا يمكن تغيير توفر فرع قبل اعتماده.');
        $showroom->is_available = $validated['is_available'];
        $showroom->save();
        return response()->json(['message' => 'تم تحديث توفر الفرع.', 'data' => $this->showroomPayload($showroom)]);
    }

    public function deleteShowroom(Request $request, int $showroomId): JsonResponse
    {
        $dealer = $this->dealer($request);
        abort_if($dealer->showrooms()->count() <= 1, 409, 'لا يمكن حذف الفرع الوحيد المرتبط بالحساب.');
        $showroom = $dealer->showrooms()->whereKey($showroomId)->firstOrFail();
        $showroom->delete();
        return response()->json(['message' => 'تم حذف الفرع.']);
    }

    public function showroomDocumentFile(Request $request, int $showroomId, int $documentId): BinaryFileResponse
    {
        $dealer = $this->dealer($request);
        $showroom = $dealer->showrooms()->whereKey($showroomId)->firstOrFail();
        $document = $showroom->documents()->whereKey($documentId)->firstOrFail();
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);
        $path = Storage::disk('local')->path($document->file_path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        $response = new BinaryFileResponse($path, 200, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->setContentDisposition('attachment', $document->original_name ?: basename($path));
        return $response;
    }

    public function showroomImage(Request $request, int $showroomId): BinaryFileResponse
    {
        $dealer = $this->dealer($request);
        $showroom = $dealer->showrooms()->whereKey($showroomId)->firstOrFail();
        $imagePath = filled($showroom->image_path)
            ? (string) $showroom->image_path
            : (string) ($this->legacyRegistrationImagePath($showroom) ?? '');
        abort_unless($imagePath !== '', 404);

        // Match provider branch image behavior, including legacy public-disk and
        // absolute/legacy paths already stored in the database.
        $resolved = $this->resolveShowroomFile($imagePath);
        abort_unless($resolved !== null, 404, 'صورة الفرع غير موجودة.');
        [$disk, $relativePath] = $resolved;
        $absolutePath = Storage::disk($disk)->path($relativePath);
        $imageInfo = @getimagesize($absolutePath);
        $mime = is_array($imageInfo) && is_string($imageInfo['mime'] ?? null)
            ? strtolower($imageInfo['mime'])
            : strtolower((new \finfo(FILEINFO_MIME_TYPE))->file($absolutePath) ?: 'application/octet-stream');
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/bmp'], true), 404);

        $response = new BinaryFileResponse($absolutePath, 200, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->setContentDisposition('inline', basename($relativePath));

        return $response;
    }

    public function notifications(Request $request): JsonResponse
    {
        $dealer = $this->dealer($request);
        $preferences = array_replace(self::DEFAULT_PREFERENCES, $dealer->notification_preferences ?? []);
        $items = Notification::query()
            ->whereHas('users', fn ($query) => $query->where('users.id', $request->user()->id))
            ->orderByDesc('notification_time')->orderByDesc('notification_id')->limit(100)->get()
            ->filter(fn (Notification $item): bool => $this->notificationEnabled($item, $preferences))
            ->map(fn (Notification $item): array => [
                'id' => (int) $item->notification_id, 'title' => $item->notification_title,
                'message' => $item->content, 'type' => $item->notification_type,
                'time' => $item->notification_time?->toIso8601String(),
            ])->values();
        return response()->json(['data' => ['notifications' => $items]]);
    }

    public function ratings(Request $request): JsonResponse
    {
        $dealerId = (int) $request->user()->id;
        $request->validate(['showroom_id' => ['sometimes', 'integer']]);
        $base = Rating::query()->whereNotNull('customer_id')
            ->whereHas('car', fn ($query) => $query->where('dealer_id', $dealerId));
        if ($request->filled('showroom_id')) {
            $showroomId = (int) $request->query('showroom_id');
            abort_unless(Showroom::query()->where('showroom_id', $showroomId)
                ->where('user_id', $dealerId)->exists(), 404);
            $base->whereHas('car', fn ($query) => $query->where('showroom_id', $showroomId));
        }
        $ratings = (clone $base)->with(['customer.user:id,name', 'car.carModel.manufacturer'])
            ->orderByDesc('rating_date')->orderByDesc('rating_id')->paginate(20);

        return response()->json(['data' => [
            'average' => round((float) ((clone $base)->avg('number_of_stars') ?? 0), 1),
            'count' => $ratings->total(),
            'ratings' => $ratings->getCollection()->map(fn (Rating $rating): array => [
                'id' => (int) $rating->rating_id,
                'name' => $rating->customer?->user?->name ?? 'عميل',
                'stars' => (int) $rating->number_of_stars,
                'comment' => $rating->comment,
                'date' => $rating->rating_date?->toDateString(),
                'vehicle' => trim(($rating->car?->carModel?->manufacturer?->manufacturer_name ?? '').' '.($rating->car?->carModel?->model_name ?? '')),
            ])->values(),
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

        return response()->json([
            'message' => 'شكرًا لك، تم إرسال تقييم المنصة.',
            'data' => ['id' => (int) $rating->rating_id],
        ], 201);
    }

    public function documents(Request $request): JsonResponse
    {
        $this->dealer($request);
        $types = ['identity', 'commercial_register', 'agency_license', 'premises_proof', 'showroom_image'];
        $documents = Document::query()->where('user_id', $request->user()->id)
            ->whereIn('document_type', $types)->orderByDesc('document_id')->get()
            ->unique('document_type')->keyBy('document_type');
        return response()->json(['data' => [
            'request_status' => $request->user()->verifiedUser?->request_status,
            'documents' => collect($types)->mapWithKeys(function (string $type) use ($documents): array {
                $document = $documents->get($type);
                return [$type => $document ? [
                    'id' => (int) $document->document_id,
                    'name' => $document->original_name ?: basename($document->document_link),
                    'submission_date' => $document->submission_date?->toDateString(),
                ] : null];
            }),
        ]]);
    }

    public function replaceDocuments(Request $request): JsonResponse
    {
        $types = ['identity', 'commercial_register', 'agency_license', 'premises_proof'];
        $rules = [];
        foreach ($types as $type) $rules['documents.'.$type] = ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
        $request->validate($rules, ['documents.*.mimes' => 'ارفع PDF أو JPG أو PNG.', 'documents.*.max' => 'الحد الأقصى لكل ملف 5 ميجابايت.']);
        $uploads = array_filter($request->file('documents', []), fn ($file): bool => $file instanceof UploadedFile);
        if ($uploads === []) return response()->json(['message' => 'اختر وثيقة واحدة على الأقل لاستبدالها.'], 422);
        $this->dealer($request);
        $stored = [];
        try {
            foreach ($uploads as $type => $file) {
                $path = $file->store('dealer-verification/'.$request->user()->id, 'local');
                if (! $path) throw new RuntimeException('تعذر حفظ الوثيقة.');
                $stored[] = [$path, $type, $file->getClientOriginalName()];
            }
            DB::transaction(function () use ($request, $stored): void {
                foreach ($stored as [$path, $type, $name]) {
                    Document::query()->create([
                        'user_id' => $request->user()->id, 'document_type' => $type,
                        'document_link' => $path, 'original_name' => $name,
                        'submission_date' => now()->toDateString(),
                    ]);
                }
                $verification = $request->user()->verifiedUser()->firstOrFail();
                $verification->request_status = 'pending';
                $verification->rejection_reason = null;
                $verification->reviewed_at = null;
                $verification->save();
            });
        } catch (Throwable $exception) {
            foreach ($stored as [$path]) Storage::disk('local')->delete($path);
            throw $exception;
        }
        return response()->json(['message' => 'تم حفظ الوثائق وإعادة الطلب إلى مراجعة الإدارة.', 'data' => ['request_status' => 'pending']], 201);
    }

    public function documentFile(Request $request, int $documentId): BinaryFileResponse
    {
        $this->dealer($request);
        $document = Document::query()->where('user_id', $request->user()->id)->whereKey($documentId)->firstOrFail();
        $path = ltrim(str_replace('\\', '/', $document->document_link), '/');
        foreach (['storage/app/private/', 'app/private/', 'private/'] as $prefix) {
            if (str_starts_with($path, $prefix)) { $path = substr($path, strlen($prefix)); break; }
        }
        abort_unless(Storage::disk('local')->exists($path), 404, 'الوثيقة غير موجودة.');
        $absolute = Storage::disk('local')->path($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($absolute) ?: 'application/octet-stream';
        $response = new BinaryFileResponse($absolute, 200, ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
        $response->setContentDisposition('attachment', $document->original_name ?: basename($path));
        return $response;
    }

    public function settings(Request $request): JsonResponse
    {
        $dealer = $this->dealer($request);
        return response()->json(['data' => [
            'is_available' => (bool) ($dealer->is_available ?? true),
            'notification_preferences' => array_replace(
                self::DEFAULT_PREFERENCES, $dealer->notification_preferences ?? []),
        ]]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $dealer = $this->dealer($request);
        $validated = $request->validate([
            'is_available' => ['sometimes', 'boolean'],
            'notification_preferences' => ['sometimes', 'array'],
            'notification_preferences.orders' => ['sometimes', 'boolean'],
            'notification_preferences.messages' => ['sometimes', 'boolean'],
            'notification_preferences.account' => ['sometimes', 'boolean'],
            'notification_preferences.offers' => ['sometimes', 'boolean'],
            'notification_preferences.push' => ['sometimes', 'boolean'],
            'notification_preferences.email' => ['sometimes', 'boolean'],
        ]);
        if (array_key_exists('notification_preferences', $validated)) {
            $dealer->notification_preferences = array_replace(
                self::DEFAULT_PREFERENCES,
                $dealer->notification_preferences ?? [],
                $validated['notification_preferences'],
            );
        }
        if (array_key_exists('is_available', $validated)) {
            $dealer->is_available = $validated['is_available'];
        }
        $dealer->save();
        return $this->settings($request);
    }

    public function publicAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'showroom_name' => ['required', 'string', 'max:255'],
        ]);
        $showroom = Showroom::query()
            ->where('showroom_name', $validated['showroom_name'])
            ->where('review_status', 'approved')
            ->whereHas('carDealer.verifiedUser', fn ($query) => $query->where('request_status', 'approved'))
            ->with('carDealer')
            ->first();

        return response()->json(['data' => [
            'available' => $showroom === null ? null : (bool) ($showroom->is_available ?? true),
        ]]);
    }

    private function dealer(Request $request): CarDealer
    {
        $user = $request->user();
        abort_unless($user && $user->user_type === 'car_dealer' && $user->isActive()
            && $user->email_verified_at !== null && $user->verifiedUser?->request_status === 'approved',
            403, 'يجب تأكيد البريد وموافقة الإدارة لاستخدام حساب الوكيل.');
        return CarDealer::query()->with('verifiedUser')->findOrFail($user->id);
    }

    /** Resolve current and legacy paths on either private or public storage. */
    private function resolveShowroomFile(string $storedPath): ?array
    {
        $path = str_replace('\\', '/', trim($storedPath));
        $urlPath = parse_url($path, PHP_URL_PATH);
        if (is_string($urlPath) && $urlPath !== '') {
            $path = $urlPath;
        }
        if (preg_match('~(?:^|/)storage/app/(?:public|private)/(.+)$~i', $path, $matches)) {
            $path = $matches[1];
        } elseif (preg_match('~(?:^|/)storage/(.+)$~i', $path, $matches)) {
            $path = $matches[1];
        }

        $candidates = [ltrim($path, '/')];
        $prefixes = ['storage/', 'app/public/', 'app/private/', 'public/', 'private/'];
        for ($index = 0; $index < count($candidates); $index++) {
            foreach ($prefixes as $prefix) {
                if (str_starts_with($candidates[$index], $prefix)) {
                    $stripped = substr($candidates[$index], strlen($prefix));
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

    private function showroomPayload(Showroom $showroom): array
    {
        $imagePath = filled($showroom->image_path)
            ? (string) $showroom->image_path
            : $this->legacyRegistrationImagePath($showroom);
        $documents = $showroom->documents()->orderByDesc('showroom_document_id')->get()
            ->unique('document_type')->keyBy('document_type');
        return [
            'id' => (int) $showroom->showroom_id, 'name' => $showroom->showroom_name,
            'registration' => $showroom->commercial_registration_number,
            'location' => $showroom->showroom_location, 'address' => $showroom->showroom_address,
            'review_status' => $showroom->review_status ?? 'pending',
            'is_available' => (bool) ($showroom->is_available ?? true),
            'rejection_reason' => $showroom->rejection_reason,
            'phone' => $showroom->showroom_phone,
            'license_number' => $showroom->license_number,
            'latitude' => $showroom->latitude,
            'longitude' => $showroom->longitude,
            'image_endpoint' => filled($imagePath)
                ? 'auth/car-dealer/showrooms/'.$showroom->showroom_id.'/image'
                : null,
            'image_available' => filled($imagePath),
            'documents' => $documents->map(fn ($document) => [
                'id' => (int) $document->showroom_document_id,
                'type' => $document->document_type,
                'name' => $document->original_name ?: basename($document->file_path),
            ]),
        ];
    }

    /**
     * Registration historically stored the dealer's showroom/profile photo
     * in the account documents table instead of showrooms.image_path. Reuse
     * that owner-scoped photo for legacy showrooms without their own image.
     */
    private function legacyRegistrationImagePath(Showroom $showroom): ?string
    {
        $path = Document::query()
            ->where('user_id', $showroom->user_id)
            ->where('document_type', 'showroom_image')
            ->orderByDesc('document_id')
            ->value('document_link');

        return is_string($path) && $path !== '' ? $path : null;
    }

    private function storeShowroomUploads(Request $request, Showroom $showroom): void
    {
        if ($request->file('image') instanceof UploadedFile) {
            $showroom->image_path = $request->file('image')->store('dealer-showrooms/'.$showroom->showroom_id, 'local');
        }
        foreach ($request->file('documents', []) as $type => $file) {
            if (! $file instanceof UploadedFile) continue;
            $path = $file->store('dealer-showrooms/'.$showroom->showroom_id.'/documents', 'local');
            $showroom->documents()->create([
                'document_type' => $type,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'created_at' => now(),
            ]);
        }
    }

    private function notificationEnabled(Notification $notification, array $preferences): bool
    {
        $category = match ($notification->notification_type) {
            'booking', 'booking_status', 'car_booking', 'order', 'order_status' => 'orders',
            'chat_message', 'message' => 'messages',
            'verification', 'service_review', 'account_status' => 'account',
            'offer', 'promotion' => 'offers',
            default => 'account',
        };
        return ($preferences[$category] ?? true) === true;
    }

    private function notifyAdminsOfShowroom(Showroom $showroom): void
    {
        $adminIds = DB::table('admins')->orderBy('admin_id')->pluck('admin_id')->all();
        if ($adminIds === []) return;
        $notification = Notification::query()->create([
            'notification_title' => 'طلب مراجعة معرض #'.$showroom->showroom_id,
            'content' => 'أرسل وكيل السيارات '.$showroom->carDealer?->verifiedUser?->user?->name
                .' فرعًا جديدًا للمراجعة: '.$showroom->showroom_name,
            'notification_type' => 'showroom_review',
            'notification_time' => now(),
        ]);
        $notification->users()->sync($adminIds);
    }

    private function normalizeYemenPhone(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (str_starts_with($digits, '00')) $digits = substr($digits, 2);
        if (str_starts_with($digits, '967')) $digits = substr($digits, 3);
        if (str_starts_with($digits, '0')) $digits = substr($digits, 1);
        return preg_match('/^7[0-9]{8}$/', $digits) ? '+967'.$digits : null;
    }
}
