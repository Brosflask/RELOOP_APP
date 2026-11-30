<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Props every page receives (Developer 1). Pages read them with usePage().props.
 *
 *   auth.user         { id, name, email, email_verified_at } or null
 *   auth.roles        [{ value, label }]   roles the user holds
 *   auth.active_role  { value, label, dashboard } or null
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
                'user' => $user?->only('id', 'name', 'email', 'email_verified_at'),
                'roles' => $user
                    ? $user->roles->sortBy('id')->map(fn ($r) => ['value' => $r->name->value, 'label' => $r->name->label()])->values()
                    : [],
                'active_role' => $active ? [
                    'value' => $active->value,
                    'label' => $active->label(),
                    'dashboard' => $active->dashboardRoute(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
