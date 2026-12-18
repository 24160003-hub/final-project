<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStationOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->user_type === 'station_owner' && $user->stationOwner()->exists(), 403, 'هذا المسار مخصص لحسابات أصحاب المحطات.');
        abort_if($user->isSuspended(), 403, 'الحساب غير نشط.');

        return $next($request);
    }
}
