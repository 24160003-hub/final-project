<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            Auth::guard('web')->user() && Auth::guard('web')->user()->admin()->exists(),
            403,
            'غير مصرح لك بدخول لوحة الإدارة.'
        );

        return $next($request);
    }
}
