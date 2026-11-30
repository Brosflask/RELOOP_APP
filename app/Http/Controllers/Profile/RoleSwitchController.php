<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\SwitchRoleRequest;
use Illuminate\Http\RedirectResponse;

// Developer 1: switch dashboards. Only to a role the user holds (checked in the request).
class RoleSwitchController extends Controller
{
    public function __invoke(SwitchRoleRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->switchRole($request->validated('role'));

        return redirect()->route('dashboard')
            ->with('success', 'You are now using Reloop as '.strtolower($user->activeRole()->label()).'.');
    }
}
