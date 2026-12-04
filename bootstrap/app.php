<?php

use App\Http\Middleware\EnsureRoleIsVerified;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SignOutSuspendedUsers;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',          // MTN MoMo callbacks only (Developer 4)
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SignOutSuspendedUsers::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'verified_role' => EnsureRoleIsVerified::class,
            'verified' => \App\Http\Middleware\EnsureEmailIsVerifiedWhenRequired::class, // REQUIRE_EMAIL_VERIFICATION
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
