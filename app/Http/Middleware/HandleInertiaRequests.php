<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Props every page receives (Developer 1). Pages read them with usePage().props.
 *
 *   auth.user         { id, name, email, email_verified_at } or null
 *   auth.roles        [{ value, label }]   roles the user holds
 *   auth.active_role  { value, label, dashboard, needs_verification, verified } or null
 *                     needs_verification: this role must be checked by an admin
 *                     verified: an admin approved it (always true when not needed)
 *   flash             { success, error }   from ->with('success', '...')
 *
 * Only for showing the right menu. Access is always checked on the server.
 */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $active = $user?->activeRole();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? $user->only('id', 'name', 'email', 'email_verified_at') + ['avatar_url' => $user->avatarUrl()] : null,
                'roles' => $user
                    ? $user->roles->sortBy('id')->map(fn ($role) => ['value' => $role->name->value, 'label' => $role->name->label()])->values()
                    : [],
                'active_role' => $active ? [
                    'value' => $active->value,
                    'label' => $active->label(),
                    'dashboard' => $active->dashboardRoute(),
                    'needs_verification' => $active->requiresVerification(),
                    'verified' => $user->isVerifiedFor($active),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
