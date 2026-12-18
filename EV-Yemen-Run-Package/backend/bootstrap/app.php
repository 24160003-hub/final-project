<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureEligibleServiceProvider;
use App\Http\Middleware\EnsureEligibleCarDealer;
use App\Http\Middleware\EnsureStationOwner;
use App\Http\Middleware\AllowLocalPrivateNetworkCors;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
   ->withMiddleware(function (Middleware $middleware) {
    // Must wrap Laravel's HandleCors middleware so the header is present even
    // when HandleCors answers a preflight request without calling later middleware.
    $middleware->prepend(AllowLocalPrivateNetworkCors::class);

    $middleware->alias([
        'admin' => EnsureAdmin::class,
        'provider.eligible' => EnsureEligibleServiceProvider::class,
        'car-dealer.eligible' => EnsureEligibleCarDealer::class,
        'station-owner' => EnsureStationOwner::class,
    ]);

    $middleware->redirectGuestsTo('/admin/login');
})
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
