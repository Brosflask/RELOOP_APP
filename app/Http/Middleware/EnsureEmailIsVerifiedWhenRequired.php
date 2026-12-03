<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The `verified` route middleware, switchable with REQUIRE_EMAIL_VERIFICATION
 * (config auth.require_email_verification). When it is off, everyone passes;
 * when it is on, Laravel's normal email check runs.
 */
class EnsureEmailIsVerifiedWhenRequired extends EnsureEmailIsVerified
{
    public function handle($request, Closure $next, $redirectToRoute = null): Response
    {
        if (! config('auth.require_email_verification')) {
            return $next($request);
        }

        return parent::handle($request, $next, $redirectToRoute);
    }
}
