<?php

namespace App\Http\Controllers\Profile;

use App\Enums\ActivitySharing;
use App\Enums\GhanaRegion;
use App\Enums\IdDocumentType;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Admin\VerificationController as AdminVerificationController;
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
        $user = $request->user()->load('profile');
        $profile = $user->profile;

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'profile' => [...$user->only('name', 'email', 'email_verified_at'), 'phone' => $user->displayPhone()],
            'availableRoles' => collect(RoleName::selfAssignable())
                ->reject(fn (RoleName $role) => $user->hasRole($role))
                ->map(fn (RoleName $role) => ['value' => $role->value, 'label' => $role->label()])
                ->values(),
            'details' => [
                'region' => $profile?->region?->value ?? '',
                'town' => $profile?->town ?? '',
                'address' => $profile?->address ?? '',
                'gps_address' => $profile?->gps_address ?? '',
                'business_name' => $profile?->business_name ?? '',
                'business_registration_number' => $profile?->business_registration_number ?? '',
                'bio' => $profile?->bio ?? '',
            ],
            'isBusiness' => $user->hasAnyRole(RoleName::verifiable()),
            'regionOptions' => GhanaRegion::options(),
            'idTypeOptions' => IdDocumentType::options(),
            'verifications' => $this->verificationsFor($user),
            'sharing' => ($user->activity_sharing ?? ActivitySharing::DEFAULT)->value,
            'sharingOptions' => ActivitySharing::options(),
        ]);
    }

    /** One entry per role the user holds that needs checking, with the latest attempt. */
    private function verificationsFor($user): array
    {
        return collect(RoleName::verifiable())
            ->filter(fn (RoleName $role) => $user->hasRole($role))
            ->map(function (RoleName $role) use ($user) {
                $latest = $user->latestVerificationFor($role)?->load('reviewer:id,name');

                return [
                    'role' => ['value' => $role->value, 'label' => $role->label()],
                    'latest' => $latest ? [
                        ...AdminVerificationController::summary($latest),
                        'reviewer' => null,   // staff names stay internal
                        'document_url' => route('profile.verifications.document', $latest),
                    ] : null,
                    'can_apply' => $latest === null || in_array($latest->status, [VerificationStatus::Rejected, VerificationStatus::Revoked], true),
                ];
            })
            ->values()
            ->all();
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
