<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Throwable;

class CustomerAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = new User();
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->phone = $data['phone'] ?? null;
            $user->password = $data['password'];
            $user->user_type = 'customer';
            $user->save();

            Customer::create(['user_id' => $user->id]);

            return $user;
        });

        $otpSent = $this->issueEmailOtp($user);
        $token = $user->createToken('customer-api')->plainTextToken;

        return response()->json([
            'message' => $otpSent
                ? 'تم إنشاء الحساب وإرسال رمز التحقق إلى بريدك الإلكتروني.'
                : 'تم إنشاء الحساب، لكن تعذر إرسال البريد. يمكنك إعادة إرسال الرمز بعد تهيئة البريد.',
            'data' => [
                'user' => $this->userData($user),
                'token' => $token,
                'token_type' => 'Bearer',
                'otp_sent' => $otpSent,
            ],
        ], 201);
    }

    public function verifyRegistrationOtp(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $request->user();

        if (! $user || $user->user_type !== 'customer') {
            return response()->json(['message' => 'هذا المسار مخصص لحسابات العملاء.'], 403);
        }

        if ($user->email_verified_at) {
            return response()->json(['message' => 'تم تأكيد البريد الإلكتروني مسبقاً.']);
        }

        if (! $user->otp_code || ! $user->otp_expires_at || now()->greaterThanOrEqualTo($user->otp_expires_at)) {
            throw ValidationException::withMessages([
                'code' => ['انتهت صلاحية رمز التحقق. أعد إرسال رمز جديد.'],
            ]);
        }

        if (! hash_equals((string) $user->otp_code, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => ['رمز التحقق غير صحيح.'],
            ]);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ])->save();

        return response()->json(['message' => 'تم تأكيد البريد الإلكتروني بنجاح.']);
    }

    public function resendRegistrationOtp(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== 'customer') {
            return response()->json(['message' => 'هذا المسار مخصص لحسابات العملاء.'], 403);
        }

        if ($user->email_verified_at) {
            return response()->json(['message' => 'تم تأكيد البريد الإلكتروني مسبقاً.'], 409);
        }

        if (! $this->issueEmailOtp($user)) {
            return response()->json([
                'message' => 'تعذر إرسال البريد الإلكتروني. تحقق من إعدادات SMTP ثم حاول مجدداً.',
            ], 503);
        }

        return response()->json([
            'message' => 'تم إرسال رمز تحقق جديد إلى بريدك الإلكتروني.',
            'expires_in' => 600,
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('user_type', 'customer')
            ->where(function ($query) use ($data) {
                $query->where('email', $data['identifier'])
                    ->orWhere('phone', $data['identifier']);
            })
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => ['بيانات الدخول غير صحيحة.'],
            ]);
        }

        if ($user->otp_code !== null && ! $user->email_verified_at) {
            throw ValidationException::withMessages([
                'identifier' => ['أكد بريدك الإلكتروني باستخدام رمز التحقق قبل تسجيل الدخول.'],
            ]);
        }

        if ($user->isSuspended()) {
            return response()->json(['message' => 'الحساب غير نشط.'], 403);
        }

        $token = $user->createToken('customer-api')->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'data' => ['user' => $this->userData($user), 'token' => $token, 'token_type' => 'Bearer'],
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        return response()->json(['data' => $this->userData($customer->user, $customer)]);
    }

    public function update(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer->user_id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'current_location' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $customer->user->fill(array_intersect_key($data, array_flip(['name', 'email', 'phone'])))->save();
        if (array_key_exists('current_location', $data)) {
            $customer->current_location = $data['current_location'];
            $customer->save();
        }

        return response()->json([
            'message' => 'تم تحديث الملف الشخصي.',
            'data' => $this->userData($customer->user->fresh(), $customer->fresh()),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $customer->user->password)) {
            throw ValidationException::withMessages(['current_password' => ['كلمة المرور الحالية غير صحيحة.']]);
        }

        $customer->user->password = $data['password'];
        $customer->user->save();

        return response()->json(['message' => 'تم تحديث كلمة المرور.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        if ($customer instanceof JsonResponse) {
            return $customer;
        }

        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'تم تسجيل الخروج.']);
    }

    private function customer(Request $request): Customer|JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== 'customer') {
            return response()->json(['message' => 'هذا المسار مخصص لحسابات العملاء.'], 403);
        }

        $customer = Customer::query()->with('user')->find($user->id);
        if (! $customer) {
            return response()->json(['message' => 'ملف العميل غير موجود.'], 404);
        }

        if ($user->isSuspended()) {
            return response()->json(['message' => 'الحساب غير نشط.'], 403);
        }

        return $customer;
    }

    private function userData(User $user, ?Customer $customer = null): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'current_location' => $customer?->current_location,
        ];
    }

    private function issueEmailOtp(User $user): bool
    {
        $code = (string) random_int(100000, 999999);
        $user->forceFill([
            'otp_code' => $code,
            'otp_expires_at' => now()->addMinutes(10),
        ])->save();

        // Log and array mailers are useful in tests, but they do not deliver email.
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return false;
        }

        try {
            Mail::send('emails.customer-registration-otp', [
                'name' => $user->name,
                'code' => $code,
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                    ->subject('رمز تأكيد البريد الإلكتروني - EV Yemen');
            });

            return true;
        } catch (Throwable $exception) {
            Log::warning('Customer email OTP delivery failed.', [
                'user_id' => $user->id,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }
}
