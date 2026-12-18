<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CarDealer;
use App\Models\Document;
use App\Models\Showroom;
use App\Models\User;
use App\Models\VerifiedUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Mail\Mailable;
use RuntimeException;
use Throwable;

class CarDealerRegistrationController extends Controller
{
    private const DOCUMENT_TYPES = [
        'identity' => 'identity',
        'commercial_register' => 'commercial_register',
        'agency_license' => 'agency_license',
        'premises_proof' => 'premises_proof',
    ];

    public function store(Request $request): JsonResponse
    {
        $phone = $this->normalizeYemenPhone((string) $request->input('phone'));
        if ($phone !== null) {
            $request->merge(['phone' => $phone]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+9677[0-9]{8}$/', Rule::unique('users', 'phone')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'registration' => ['required', 'string', 'max:255', Rule::unique('showrooms', 'commercial_registration_number')],
            'address' => ['required', 'string', 'max:255'],
            'store_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'documents.identity' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'documents.commercial_register' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'documents.agency_license' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'documents.premises_proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب لإنشاء الحساب وفق قاعدة البيانات الحالية.',
            'phone.regex' => 'أدخل رقم هاتف يمني صالحاً.',
            'registration.unique' => 'رقم السجل التجاري مسجل مسبقاً.',
            'store_image.image' => 'يجب اختيار صورة فعلية للمعرض.',
        ]);

        $storedPaths = [];

        try {
            $user = DB::transaction(function () use ($request, $validated, &$storedPaths): User {
                $user = new User([
                    'name' => $validated['name'],
                    'email' => strtolower(trim($validated['email'])),
                    'phone' => $validated['phone'],
                    'password' => $validated['password'],
                    'status' => 'active',
                ]);
                $user->forceFill(['user_type' => 'car_dealer']);
                $user->save();

                VerifiedUser::create([
                    'user_id' => $user->id,
                    'request_status' => 'pending',
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                ]);
                CarDealer::create(['user_id' => $user->id]);
                $showroom = Showroom::create([
                    'showroom_name' => $validated['name'],
                    'showroom_location' => $validated['address'],
                    'commercial_registration_number' => $validated['registration'],
                    'showroom_address' => $validated['address'],
                    'user_id' => $user->id,
                ]);

                foreach (self::DOCUMENT_TYPES as $key => $type) {
                    $file = $request->file("documents.$key");
                    $path = $file->store("dealer-verification/{$user->id}", 'local');
                    if (! $path) {
                        throw new RuntimeException('تعذر حفظ أحد مستندات الوكيل.');
                    }
                    $storedPaths[] = $path;
                    $this->createDocument($user->id, $type, $path, $file->getClientOriginalName());
                }

                $image = $request->file('store_image');
                $imagePath = $image->store("dealer-verification/{$user->id}", 'local');
                if (! $imagePath) {
                    throw new RuntimeException('تعذر حفظ صورة المعرض.');
                }
                $storedPaths[] = $imagePath;
                // Keep the registration image attached to the initial showroom
                // as well as its account verification document.
                $showroom->image_path = $imagePath;
                $showroom->save();
                $this->createDocument($user->id, 'showroom_image', $imagePath, $image->getClientOriginalName());

                return $user;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        $verificationEmailSent = $this->sendVerificationLink($user);

        return response()->json([
            'message' => $verificationEmailSent
                ? 'تم استلام طلب التسجيل. افتح بريدك واضغط رابط التأكيد؛ ثم يبقى الحساب قيد مراجعة الإدارة.'
                : 'تم حفظ طلب التسجيل، لكن تعذر إرسال رابط تأكيد البريد. يمكنك طلب إرساله مجددًا.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => 'car_dealer',
                ],
                'verification_status' => 'pending',
                'email_verified' => false,
                'verification_email_sent' => $verificationEmailSent,
            ],
        ], 201);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::query()
            ->where('email', $email)
            ->where('user_type', 'car_dealer')
            ->first();

        if ($user && ! $user->email_verified_at) {
            $this->sendVerificationLink($user);
        }

        // Keep the response identical whether the account exists or is verified.
        return response()->json([
            'message' => 'إذا كان البريد مرتبطًا بحساب وكيل سيارات غير مؤكد، فستصلك رسالة تأكيد.',
        ], 202);
    }

    public function verifyEmail(Request $request, int $id, string $hash)
    {
        abort_unless($request->hasValidSignature(), 403, 'رابط التأكيد غير صالح أو منتهي الصلاحية.');

        $user = User::query()
            ->whereKey($id)
            ->where('user_type', 'car_dealer')
            ->firstOrFail();

        abort_unless(hash_equals(sha1($user->email), $hash), 403, 'البريد تغيّر؛ اطلب رابطًا جديدًا.');
        abort_if($user->email_verified_at, 410, 'تم استخدام رابط التأكيد مسبقًا.');

        $user->forceFill(['email_verified_at' => now()])->save();

        return response(
            '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>تأكيد البريد</title><body style="font-family:Arial,sans-serif;line-height:1.8"><h1>تم تأكيد البريد الإلكتروني</h1><p>تم تأكيد ملكية بريدك. يبقى طلب وكيل السيارات قيد مراجعة الإدارة حتى الموافقة عليه.</p></body></html>'
        )->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function sendVerificationLink(User $user): bool
    {
        $url = URL::temporarySignedRoute('car-dealer.email.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $mail = (new Mailable())
            ->subject('تأكيد البريد الإلكتروني لوكيل السيارات - EV Yemen')
            ->html('<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><body style="font-family:Arial,sans-serif;line-height:1.8"><h2>تأكيد البريد الإلكتروني</h2><p>مرحبًا '.e($user->name).'</p><p>اضغط الرابط لتأكيد ملكية بريدك. تنتهي صلاحية الرابط خلال 60 دقيقة.</p><p><a href="'.e($url).'">تأكيد البريد الإلكتروني</a></p><p>تأكيد البريد لا يوافق على طلب الحساب؛ سيبقى طلبك قيد مراجعة الإدارة.</p></body></html>');

        try {
            Mail::to($user->email)->send($mail);
            Log::info('Car dealer verification email accepted by configured mail transport.', [
                'user_id' => $user->id,
                'mailer' => config('mail.default'),
            ]);

            return true;
        } catch (Throwable $exception) {
            Log::warning('Car dealer verification email delivery attempt failed.', [
                'user_id' => $user->id,
                'mailer' => config('mail.default'),
                'exception' => $exception::class,
            ]);

            return false;
        }
    }

    private function createDocument(int $userId, string $type, string $path, string $originalName): void
    {
        Document::create([
            'document_type' => $type,
            'document_link' => $path,
            'original_name' => $originalName,
            'submission_date' => now()->toDateString(),
            'user_id' => $userId,
        ]);
    }

    private function normalizeYemenPhone(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '967')) {
            $digits = substr($digits, 3);
        }
        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^7[0-9]{8}$/', $digits) ? '+967'.$digits : null;
    }
}
