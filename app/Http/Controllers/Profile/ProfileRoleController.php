<?php

namespace App\Http\Controllers\Profile;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\AddRoleRequest;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;

// Developer 1: a user adds another everyday role to their own account (never admin).
class ProfileRoleController extends Controller
{
    public function store(AddRoleRequest $request, AuditService $audit): RedirectResponse
    {
        $role = RoleName::from($request->validated('role'));
        $request->user()->assignRole($role);
        $audit->record($request->user()->id, 'user.role_added_by_self', $request->user(), ['role' => $role->value]);

        return back()->with('success', $role->label().' role added. Switch to it from the menu at the top.');
    }
}
