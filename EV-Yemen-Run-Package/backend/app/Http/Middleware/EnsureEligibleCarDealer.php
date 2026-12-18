<?php

namespace App\Http\Middleware;

use App\Models\CarDealer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEligibleCarDealer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->user_type !== 'car_dealer' || ! CarDealer::query()->whereKey($user->id)->exists()) {
            return response()->json(['message' => 'هذا الحساب ليس حساب وكيل سيارات.', 'code' => 'wrong_role'], 403);
        }
        if (! $user->email_verified_at) {
            return response()->json(['message' => 'أكد بريدك الإلكتروني أولًا.', 'code' => 'email_not_verified'], 403);
        }
        if (! $user->isActive()) {
            return response()->json(['message' => 'الحساب غير نشط حاليًا.', 'code' => 'account_inactive'], 403);
        }
        $status = $user->verifiedUser?->request_status;
        if ($status !== 'approved') {
            return response()->json([
                'message' => $status === 'rejected' ? 'طلب التوثيق مرفوض ولا يمكن استخدام المعرض.' : 'حسابك ما زال قيد مراجعة الأدمن.',
                'code' => $status === 'rejected' ? 'dealer_rejected' : 'dealer_not_approved',
            ], 403);
        }
        return $next($request);
    }
}
