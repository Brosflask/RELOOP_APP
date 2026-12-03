<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard: `->middleware('role:buyer')` or `role:recycler,artisan` (any of).
 * Registered as the `role` alias in bootstrap/app.php. Always put `auth` first.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_if($user === null, 401);
        abort_if($user->isSuspended(), 403, 'This account is suspended. Contact Reloop support.');

        $allowed = array_map(fn (string $role) => RoleName::from($role), $roles);

        abort_unless($user->hasAnyRole($allowed), 403, 'You do not have access to this page.');

        return $next($request);
    }
}
