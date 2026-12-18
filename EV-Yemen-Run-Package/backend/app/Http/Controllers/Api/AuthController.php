<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CarDealer;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $identifier = trim($validated['identifier']);
        $user = $this->findUser($identifier);

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'بيانات الدخول غير صحيحة.',
                'code' => 'invalid_credentials',
            ], 401);
        }

        if ($user->user_type === 'car_dealer') {
            if (! filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
                return response()->json([
                    'message' => 'يسجل وكيل السيارات الدخول باستخدام البريد الإلكتروني وكلمة المرور.',
                    'code' => 'dealer_email_required',
                ], 422);
            }

            return $this->loginCarDealer($user);
        }

        if ($user->user_type !== 'service_provider') {
            return response()->json([
                'message' => 'هذا الحساب ليس حساب مزود خدمة.',
                'code' => 'wrong_role',
            ], 403);
        }

        if (! $user->email_verified_at) {
            return response()->json([
                'message' => 'أكد بريدك الإلكتروني عبر الرابط المرسل قبل تسجيل الدخول.',
                'code' => 'email_not_verified',
            ], 403);
        }

        $provider = ServiceProvider::query()
            ->with('verifiedUser')
            ->find($user->id);

        if (! $provider) {
            return response()->json([
                'message' => 'بيانات مزود الخدمة غير مكتملة.',
                'code' => 'provider_profile_missing',
            ], 403);
        }

        if (! $user->isActive() || $provider->service_provider_status !== 'active') {
            return response()->json([
                'message' => 'الحساب غير نشط. يرجى التواصل مع إدارة النظام.',
                'code' => 'account_inactive',
            ], 403);
        }

        if ($provider->verifiedUser?->request_status !== 'approved') {
            return response()->json([
                'message' => 'لم تتم الموافقة على طلب توثيق الحساب بعد.',
                'code' => 'provider_not_approved',
                'verification_status' => $provider->verifiedUser?->request_status,
            ], 403);
        }

        $token = $user->createToken(
            'flutter-service-provider',
            ['service-provider'],
            now()->addDays(30)
        );

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at?->toISOString(),
                'user' => $this->userPayload($user, $provider),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $provider = $user
            ? ServiceProvider::query()->with('verifiedUser')->find($user->id)
            : null;

        if (! $user || $user->user_type !== 'service_provider' || ! $provider) {
            return response()->json([
                'message' => 'هذا الحساب غير مصرح له باستخدام واجهة مزود الخدمة.',
                'code' => 'wrong_role',
            ], 403);
        }

        if (! $user->email_verified_at) {
            return response()->json(['message' => 'أكد بريدك الإلكتروني أولًا.', 'code' => 'email_not_verified'], 403);
        }

        if (! $user->isActive() || $provider->service_provider_status !== 'active') {
            return response()->json([
                'message' => 'الحساب غير نشط.',
                'code' => 'account_inactive',
            ], 403);
        }

        if ($provider->verifiedUser?->request_status !== 'approved') {
            return response()->json([
                'message' => 'حساب مزود الخدمة غير معتمد حالياً.',
                'code' => 'provider_not_approved',
            ], 403);
        }

        return response()->json([
            'data' => ['user' => $this->userPayload($user, $provider)],
        ]);
    }

    public function carDealerMe(Request $request): JsonResponse
    {
        $user = $request->user();
        $dealer = $user
            ? CarDealer::query()->with('verifiedUser')->find($user->id)
            : null;

        if (! $user || $user->user_type !== 'car_dealer' || ! $dealer) {
            return response()->json([
                'message' => 'هذا الحساب غير مصرح له باستخدام واجهة وكيل السيارات.',
                'code' => 'wrong_role',
            ], 403);
        }

        if (! $user->email_verified_at) {
            return response()->json([
                'message' => 'أكد بريدك الإلكتروني عبر الرابط المرسل أولًا.',
                'code' => 'dealer_email_not_verified',
            ], 403);
        }

        if (! $user->isActive()) {
            return response()->json([
                'message' => 'الحساب غير نشط. يرجى التواصل مع إدارة النظام.',
                'code' => 'account_inactive',
            ], 403);
        }

        if ($dealer->verifiedUser?->request_status !== 'approved') {
            $rejectionReason = trim((string) $dealer->verifiedUser?->rejection_reason);
            $rejected = $dealer->verifiedUser?->request_status === 'rejected';
            return response()->json([
                'message' => $rejected
                    ? ($rejectionReason !== ''
                        ? 'تم رفض طلب الحساب. السبب: '.$rejectionReason
                        : 'تم رفض طلب الحساب. يرجى التواصل مع الإدارة.')
                    : 'حسابك ما زال قيد مراجعة الإدارة.',
                'code' => $rejected ? 'dealer_rejected' : 'dealer_pending',
                'verification_status' => $dealer->verifiedUser?->request_status,
            ], 403);
        }

        return response()->json([
            'data' => ['user' => $this->carDealerPayload($user, $dealer)],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'تم تسجيل الخروج بنجاح.']);
    }

    private function findUser(string $identifier): ?User
    {
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return User::query()->where('email', strtolower($identifier))->first();
        }

        $digits = preg_replace('/\D+/', '', $identifier) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '967')) {
            $digits = substr($digits, 3);
        }
        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        $phoneVariants = array_unique([
            $identifier,
            $digits,
            '0'.$digits,
            '967'.$digits,
            '+967'.$digits,
            '+967 '.$digits,
        ]);

        return User::query()->whereIn('phone', $phoneVariants)->first();
    }

    private function loginCarDealer(User $user): JsonResponse
    {
        $dealer = CarDealer::query()->with('verifiedUser')->find($user->id);
        if (! $dealer) {
            return response()->json([
                'message' => 'بيانات وكيل السيارات غير مكتملة.',
                'code' => 'dealer_profile_missing',
            ], 403);
        }

        if (! $user->email_verified_at) {
            return response()->json([
                'message' => 'أكد بريدك الإلكتروني عبر الرابط المرسل قبل تسجيل الدخول.',
                'code' => 'dealer_email_not_verified',
            ], 403);
        }

        if (! $user->isActive()) {
            return response()->json([
                'message' => 'الحساب غير نشط. يرجى التواصل مع إدارة النظام.',
                'code' => 'account_inactive',
            ], 403);
        }

        $status = $dealer->verifiedUser?->request_status;
        if ($status !== 'approved') {
            $rejected = $status === 'rejected';
            $rejectionReason = trim((string) $dealer->verifiedUser?->rejection_reason);
            return response()->json([
                'message' => $rejected
                    ? ($rejectionReason !== ''
                        ? 'تم رفض طلب حسابك. السبب: '.$rejectionReason
                        : 'تم رفض طلب حسابك. يرجى التواصل مع الإدارة.')
                    : 'تم استلام طلبك وهو قيد مراجعة الأدمن. ستتمكن من الدخول بعد الموافقة.',
                'code' => $rejected ? 'dealer_rejected' : 'dealer_pending',
                'verification_status' => $status ?? 'pending',
                'rejection_reason' => $rejected ? $dealer->verifiedUser?->rejection_reason : null,
            ], 403);
        }

        $token = $user->createToken(
            'flutter-car-dealer',
            ['car-dealer'],
            now()->addDays(30)
        );

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at?->toISOString(),
                'user' => $this->carDealerPayload($user, $dealer),
            ],
        ]);
    }

    private function carDealerPayload(User $user, CarDealer $dealer): array
    {
        $showroom = $dealer->showrooms()->first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => 'car_dealer',
            'verification_status' => $dealer->verifiedUser?->request_status,
            'showroom' => $showroom ? [
                'id' => $showroom->showroom_id,
                'name' => $showroom->showroom_name,
                'registration' => $showroom->commercial_registration_number,
                'address' => $showroom->showroom_address,
            ] : null,
        ];
    }

    private function userPayload(User $user, ServiceProvider $provider): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => 'service_provider',
            'service_type' => $provider->service_type,
            'provider_subtype' => $provider->provider_subtype,
            'service_provider_status' => $provider->service_provider_status,
            'verification_status' => $provider->verifiedUser?->request_status,
        ];
    }
}
