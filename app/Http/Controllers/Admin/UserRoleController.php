<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GrantRoleRequest;
use App\Models\User;
use App\Services\Admin\UserAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserRoleController extends Controller
{
    public function store(GrantRoleRequest $request, User $user, UserAdminService $admin): RedirectResponse
    {
        $role = RoleName::from($request->validated('role'));
        $admin->grantRole($request->user(), $user, $role);

        return back()->with('success', "{$user->name} now has the {$role->label()} role.");
    }

    public function destroy(Request $request, User $user, RoleName $role, UserAdminService $admin): RedirectResponse
    {
        $admin->removeRole($request->user(), $user, $role);

        return back()->with('success', "Removed the {$role->label()} role from {$user->name}.");
    }
}
