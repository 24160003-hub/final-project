<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\ServiceProvider;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ServiceProviderAccountSettingsController extends Controller
{
    private const DEFAULT_NOTIFICATION_PREFERENCES = [
        'reviews' => true,
        'account' => true,
        'offers' => false,
    ];

    public function settings(Request $request): JsonResponse
    {
        $provider = $this->providerFor($request);

        return response()->json(['data' => [
            'is_available' => (bool) ($provider->is_available ?? true),
            'notification_preferences' => $provider->notification_preferences,
            'settings_initialized' => (bool) $provider->settings_initialized,
        ]]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'is_available' => ['sometimes', 'required', 'boolean'],
            'notification_preferences' => ['sometimes', 'required', 'array'],
            'notification_preferences.reviews' => ['sometimes', 'boolean'],
            'notification_preferences.account' => ['sometimes', 'boolean'],
            'notification_preferences.offers' => ['sometimes', 'boolean'],
        ]);

        $provider = $this->providerFor($request);
        if (array_key_exists('is_available', $validated)) {
            $provider->is_available = $validated['is_available'];
        }
        if (array_key_exists('notification_preferences', $validated)) {
            $current = $provider->notification_preferences
                ?? self::DEFAULT_NOTIFICATION_PREFERENCES;
            $provider->notification_preferences = array_replace(
                $current,
                $validated['notification_preferences']
            );
        }
        $provider->settings_initialized = true;
        $provider->save();

        return response()->json([
            'message' => 'تم حفظ الإعدادات بنجاح.',
            'data' => [
                'is_available' => (bool) $provider->is_available,
                'notification_preferences' => $provider->notification_preferences,
                'settings_initialized' => true,
            ],
        ]);
    }

    public function documents(Request $request): JsonResponse
    {
        $provider = $this->providerForDocumentManagement($request);
        $verification = $provider->verifiedUser()->with('documents')->first();

        return response()->json(['data' => [
            'email_verified' => $request->user()->email_verified_at !== null,
            'request_status' => $verification?->request_status,
            'rejection_reason' => $verification?->rejection_reason,
            'service_provider_status' => $provider->service_provider_status,
            'documents' => ($verification?->documents ?? collect())
                ->sortBy('document_id')
                ->map(fn (Document $document): array => $this->documentPayload($document))
                ->values(),
        ]]);
    }

    public function updateDocuments(Request $request): JsonResponse
    {
        $types = ['identity', 'commercial_register', 'activity_license', 'premises_proof'];
        $rules = [];
        foreach ($types as $type) {
            $rules['documents.'.$type] = ['sometimes', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
        }
        $request->validate($rules, [
            'documents.*.mimes' => 'ارفع المستند بصيغة PDF أو JPG أو PNG.',
            'documents.*.max' => 'يجب ألا يتجاوز حجم المستند 2 ميجابايت.',
        ]);
        $uploads = array_filter(
            $request->file('documents', []),
            fn ($file): bool => $file instanceof UploadedFile
        );
        if ($uploads === []) {
            return response()->json([
                'message' => 'اختر مستندًا واحدًا على الأقل لاستبداله.',
                'errors' => ['documents' => ['اختر مستندًا واحدًا على الأقل لاستبداله.']],
            ], 422);
        }

        $provider = $this->providerForDocumentManagement($request);
        $verifiedUser = $provider->verifiedUser()->firstOrFail();
        $storedPaths = [];
        try {
            foreach ($uploads as $file) {
                $path = $file->store('provider-verification/'.$provider->user_id, 'local');
                if (! $path) {
                    throw new \RuntimeException('تعذر حفظ أحد مستندات التحقق.');
                }
                $storedPaths[] = $path;
            }

            DB::transaction(function () use ($provider, $verifiedUser, $uploads, $storedPaths): void {
                $position = 0;
                foreach ($uploads as $type => $file) {
                    // Keep prior document rows and files as an audit trail; the
                    // newest submission for each type is the current version.
                    Document::query()->create([
                        'user_id' => $provider->user_id,
                        'document_type' => $type,
                        'document_link' => $storedPaths[$position++],
                        'original_name' => $file->getClientOriginalName(),
                        'submission_date' => now()->toDateString(),
                    ]);
                }

                $verifiedUser->request_status = 'pending';
                $verifiedUser->rejection_reason = null;
                $verifiedUser->reviewed_at = null;
                $verifiedUser->save();
                $provider->service_provider_status = 'pending';
                $provider->save();

                $adminIds = DB::table('admins')->orderBy('admin_id')->pluck('admin_id')->all();
                if ($adminIds !== []) {
                    $notification = Notification::query()->create([
                        'notification_title' => 'إعادة إرسال وثائق مزود الخدمة #'.$provider->user_id,
                        'content' => 'أعاد مزود الخدمة '.$verifiedUser->user?->name
                            .' إرسال وثائق التحقق، والطلب بانتظار المراجعة.',
                        'notification_type' => 'provider_documents_resubmission',
                        'notification_time' => now(),
                    ]);
                    $notification->users()->sync($adminIds);
                }
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return response()->json([
            'message' => 'تم إرسال الوثائق الجديدة. أُعيد الطلب لمراجعة الإدارة، وتوقف استخدام الحساب حتى صدور القرار.',
            'data' => [
                'request_status' => 'pending',
                'service_provider_status' => 'pending',
            ],
        ], 201);
    }

    public function documentFile(Request $request, int $documentId): BinaryFileResponse
    {
        $provider = $this->providerForDocumentManagement($request);
        $document = Document::query()
            ->where('user_id', $provider->user_id)
            ->whereKey($documentId)
            ->firstOrFail();
        $resolved = $this->resolveDocumentPath($document->document_link);
        abort_unless($resolved !== null, 404, 'المستند غير موجود في التخزين.');

        [$disk, $path] = $resolved;
        $absolutePath = Storage::disk($disk)->path($path);
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($absolutePath)
            ?: 'application/octet-stream';
        $name = preg_replace('/[\\x00-\\x1F\\x7F]/u', '_', $document->original_name ?: basename($path));
        $response = new BinaryFileResponse($absolutePath, 200, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->setContentDisposition('attachment', $name ?: basename($path));

        return $response;
    }

    private function providerFor(Request $request): ServiceProvider
    {
        $user = $request->user();
        $provider = ServiceProvider::query()->with('verifiedUser')->find($user->id);
        abort_unless(
            $user->user_type === 'service_provider'
                && $user->isActive()
                && $user->currentAccessToken()?->can('service-provider') === true
                && $provider?->service_provider_status === 'active'
                && $provider->verifiedUser?->request_status === 'approved',
            403,
            'هذا الحساب غير مصرح له بإدارة إعدادات مزود الخدمة.'
        );

        return $provider;
    }

    private function providerForDocumentManagement(Request $request): ServiceProvider
    {
        $user = $request->user();
        $provider = ServiceProvider::query()->with('verifiedUser')->find($user->id);
        abort_unless(
            $user->user_type === 'service_provider'
                && $user->isActive()
                && $user->email_verified_at !== null
                && $provider !== null
                && $provider->verifiedUser !== null,
            403,
            'إدارة وثائق التحقق متاحة لصاحب حساب مزود الخدمة بعد تأكيد البريد.'
        );

        return $provider;
    }

    private function documentPayload(Document $document): array
    {
        $resolved = $this->resolveDocumentPath($document->document_link);

        return [
            'id' => (int) $document->document_id,
            'type' => $document->document_type,
            'name' => $document->original_name
                ?: basename(str_replace('\\', '/', $document->document_link)),
            'submission_date' => $document->submission_date?->toDateString(),
            'available' => $resolved !== null,
            'download_endpoint' => $resolved === null
                ? null
                : 'auth/service-provider/verification-documents/'.$document->document_id.'/file',
        ];
    }

    private function resolveDocumentPath(string $storedPath): ?array
    {
        $path = ltrim(str_replace('\\', '/', $storedPath), '/');
        foreach ([
            'storage/app/private/', 'storage/app/public/',
            'app/private/', 'app/public/', 'private/', 'public/',
        ] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }
        if ($path === '' || in_array('..', explode('/', $path), true)) {
            return null;
        }
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return [$disk, $path];
            }
        }

        return null;
    }
}
