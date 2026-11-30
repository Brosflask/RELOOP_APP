<?php

namespace App\Http\Controllers\Profile;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

// Developer 1: Breeze's profile controller, moved to Profile/ and extended with phone and roles.
class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'profile' => [...$user->only('name', 'email', 'email_verified_at'), 'phone' => $user->displayPhone()],
            'availableRoles' => collect(RoleName::selfAssignable())
                ->reject(fn (RoleName $r) => $user->hasRole($r))
                ->map(fn (RoleName $r) => ['value' => $r->value, 'label' => $r->label()])
                ->values(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        if ($user->isDirty('phone')) {
            $user->phone_verified_at = null;
        }

        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Profile saved.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $user = $request->user();
        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
