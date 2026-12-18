<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEligibleServiceProvider
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->user_type !== 'service_provider') {
            return response()->json(['message' => 'هذا الحساب ليس حساب مزود خدمة.', 'code' => 'wrong_role'], 403);
        }
        if (! $user->email_verified_at) {
            return response()->json(['message' => 'أكد بريدك الإلكتروني أولًا.', 'code' => 'email_not_verified'], 403);
        }
        $provider = \App\Models\ServiceProvider::query()->with('verifiedUser')->find($user->id);
        if (! $provider || $provider->verifiedUser?->request_status !== 'approved'
            || $provider->service_provider_status !== 'active' || ! $user->isActive()) {
            return response()->json(['message' => 'حسابك ما زال قيد مراجعة الأدمن أو غير نشط.', 'code' => 'provider_not_approved'], 403);
        }
        return $next($request);
    }
}
