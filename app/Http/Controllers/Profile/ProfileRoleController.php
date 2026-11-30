<?php

namespace App\Http\Controllers\Profile;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\AddRoleRequest;
use Illuminate\Http\RedirectResponse;

// Developer 1: a user adds another everyday role to their own account (never admin).
class ProfileRoleController extends Controller
{
    public function store(AddRoleRequest $request): RedirectResponse
    {
        $role = RoleName::from($request->validated('role'));
        $request->user()->assignRole($role);

        return back()->with('success', $role->label().' role added. Switch to it from the menu at the top.');
    }
}
