<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Developer 1. `verified_role:recycler` lets a request through only when an
 * admin has approved the user for that role. Use it after `role:` on actions
 * that need a checked business (for example publishing a listing). With
 * several roles (`verified_role:recycler,artisan`) any one approved is enough.
 */
class EnsureRoleIsVerified
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        foreach ($roles as $role) {
            if ($user?->isVerifiedFor($role)) {
                return $next($request);
            }
        }

        $label = implode(' or ', array_map(fn ($roleValue) => strtolower(RoleName::tryFrom($roleValue)?->label() ?? $roleValue), $roles));
        $message = "You need to be verified as {$label} to do this. Send your documents from your profile.";

        if ($request->expectsJson()) {
            abort(403, $message);
        }

        return redirect()->route('profile.edit')->with('error', $message);
    }
}
