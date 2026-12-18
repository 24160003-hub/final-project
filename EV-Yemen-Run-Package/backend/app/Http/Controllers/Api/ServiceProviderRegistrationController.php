<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Facility;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Models\VerifiedUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ServiceProviderRegistrationController extends Controller
{
    private const DOCUMENT_TYPES = [
        'identity' => 'identity',
        'commercial_register' => 'commercial_register',
        'activity_license' => 'activity_license',
        'premises_proof' => 'premises_proof',
    ];

    public function store(Request $request): JsonResponse
    {
        $digits = preg_replace('/\D+/', '', (string) $request->input('phone')) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '967')) {
            $digits = substr($digits, 3);
        }
        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }
        if (preg_match('/^7\d{8}$/', $digits)) {
            $request->merge(['phone' => '+967'.$digits]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+9677[0-9]{8}$/',
                Rule::unique('users', 'phone'),
            ],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'business_name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'commercial_registration_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('facilities', 'commercial_registration_number'),
            ],
            'category' => ['required', 'string', 'max:255'],
            'provider_subtype' => [
                'sometimes', 'nullable',
                Rule::in(['workshop_owner', 'spare_parts_provider']),
            ],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'store_image' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'documents.identity' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'documents.commercial_register' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'documents.activity_license' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'documents.premises_proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب لإنشاء الحساب.',
            'phone.regex' => 'أدخل رقم هاتف يمني صالحاً.',
            'store_image.image' => 'يجب أن تكون صورة المنشأة صورة فعلية.',
        ]);

        $storedPaths = [];

        try {
            $user = DB::transaction(function () use ($request, $validated, &$storedPaths): User {
                $user = new User([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'password' => $validated['password'],
                    'status' => 'active',
                ]);
                $user->forceFill(['user_type' => 'service_provider']);
                $user->save();

                VerifiedUser::create([
                    'user_id' => $user->id,
                    'request_status' => 'pending',
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                ]);

                ServiceProvider::create([
                    'user_id' => $user->id,
                    'service_provider_status' => 'pending',
                    'service_type' => 'facility',
                    'provider_subtype' => $validated['provider_subtype'] ?? null,
                ]);

                Facility::create([
                    'user_id' => $user->id,
                    'facility_name' => $validated['business_name'],
                    'facility_city' => $validated['city'],
                    'facility_address' => $validated['address'],
                    'facility_location' => $validated['latitude'].','.$validated['longitude'],
                    'business_category' => $validated['category'],
                    'commercial_registration_number' => $validated['commercial_registration_number'],
                    'review_status' => 'pending',
                ]);

                $documents = $request->file('documents', []);
                foreach (self::DOCUMENT_TYPES as $key => $type) {
                    $path = $documents[$key]->store("provider-verification/{$user->id}", 'local');
                    if (! $path) {
                        throw new RuntimeException('تعذر حفظ أحد مستندات التسجيل.');
                    }
                    $storedPaths[] = $path;
                    $this->createDocument(
                        $user->id,
                        $type,
                        $path,
                        $documents[$key]->getClientOriginalName()
                    );
                }

                $imagePath = $request->file('store_image')
                    ->store("provider-verification/{$user->id}", 'local');
                if (! $imagePath) {
                    throw new RuntimeException('تعذر حفظ صورة المنشأة.');
                }
                $storedPaths[] = $imagePath;
                $this->createDocument(
                    $user->id,
                    'facility_image',
                    $imagePath,
                    $request->file('store_image')->getClientOriginalName()
                );

                return $user;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        $verificationEmailSent = $this->sendVerificationLink($user);

        return response()->json([
            'message' => $verificationEmailSent
                ? 'تم إرسال طلب التسجيل ورابط تأكيد البريد.'
                : 'تم حفظ طلب التسجيل، لكن تعذر إرسال رابط التأكيد. اطلب إعادة الإرسال لاحقًا.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => 'service_provider',
                    'provider_subtype' => $validated['provider_subtype'] ?? null,
                ],
                'verification_status' => 'pending',
                'service_provider_status' => 'pending',
            ],
        ], 201);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::query()->where('email', trim($validated['email']))
            ->where('user_type', 'service_provider')->first();
        if ($user && ! $user->email_verified_at) {
            $this->sendVerificationLink($user);
        }
        return response()->json(['message' => 'إذا كان البريد مرتبطًا بحساب مزود خدمة غير مؤكد، فستصلك رسالة تأكيد.'], 202);
    }

    public function verifyEmail(Request $request, int $id, string $hash)
    {
        abort_unless($request->hasValidSignature(), 403, 'رابط التأكيد غير صالح أو منتهي الصلاحية.');
        $user = User::query()->whereKey($id)->where('user_type', 'service_provider')->firstOrFail();
        abort_unless(hash_equals(sha1($user->email), $hash), 403, 'البريد تغيّر؛ اطلب رابطًا جديدًا.');
        abort_if($user->email_verified_at, 410, 'تم استخدام رابط التأكيد مسبقًا.');
        $user->forceFill(['email_verified_at' => now()])->save();
        return response('<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>تأكيد البريد</title><h1>تم تأكيد البريد الإلكتروني</h1><p>يبقى طلبك قيد مراجعة الأدمن.</p></html>')->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function sendVerificationLink(User $user): bool
    {
        $url = URL::temporarySignedRoute('provider.email.verify', now()->addMinutes(60), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        $mail = (new Mailable())
            ->subject('تأكيد البريد الإلكتروني - EV Yemen')
            ->html('<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><body style="font-family:Arial,sans-serif;line-height:1.8"><h2>تأكيد البريد الإلكتروني</h2><p>مرحبًا '.e($user->name).'</p><p>اضغط الرابط التالي لتأكيد بريدك. تنتهي صلاحيته خلال 60 دقيقة:</p><p><a href="'.e($url).'">تأكيد البريد الإلكتروني</a></p></body></html>');
        try {
            Mail::to($user->email)->send($mail);
            Log::info('Provider verification email accepted by configured mail transport.', [
                'user_id' => $user->id,
                'mailer' => config('mail.default'),
            ]);
            return true;
        } catch (Throwable $exception) {
            Log::warning('Provider verification email delivery attempt failed.', [
                'user_id' => $user->id,
                'mailer' => config('mail.default'),
                'exception' => $exception::class,
            ]);
            return false;
        }
    }

    private function createDocument(
        int $userId,
        string $type,
        string $path,
        ?string $originalName = null
    ): void
    {
        Document::create([
            'document_type' => $type,
            'document_link' => $path,
            'original_name' => $originalName,
            'submission_date' => now()->toDateString(),
            'user_id' => $userId,
        ]);
    }
}
