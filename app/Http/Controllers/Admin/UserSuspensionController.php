<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReinstateUserRequest;
use App\Http\Requests\Admin\SuspendUserRequest;
use App\Models\User;
use App\Services\Admin\UserAdminService;
use Illuminate\Http\RedirectResponse;

class UserSuspensionController extends Controller
{
    public function store(SuspendUserRequest $request, User $user, UserAdminService $admin): RedirectResponse
    {
        $admin->suspend($request->user(), $user, $request->validated('reason'));

        return back()->with('success', "{$user->name} is suspended and has been signed out.");
    }

    public function destroy(ReinstateUserRequest $request, User $user, UserAdminService $admin): RedirectResponse
    {
        $admin->reinstate($request->user(), $user, $request->validated('note'));

        return back()->with('success', "{$user->name} can sign in again.");
    }
}
