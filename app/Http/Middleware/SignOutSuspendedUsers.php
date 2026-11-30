<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every web request. A suspended account is signed out at once,
 * including on pages that only use `auth` (orders, messages, profile), so a
 * suspension never waits for the person's session to expire.
 */
class SignOutSuspendedUsers
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->isSuspended()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, 'This account is suspended. Contact Reloop support.');
            }

            return redirect()->route('login')->withErrors(['email' => 'This account is suspended. Contact Reloop support.']);
        }

        return $next($request);
    }
}
