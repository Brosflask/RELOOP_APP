<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewVerificationRequest;
use App\Models\Verification;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Developer 1. Admins check the documents of collectors, recyclers and artisans. */
class VerificationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(VerificationStatus::class)],
            'role' => ['nullable', Rule::in(array_map(fn (RoleName $r) => $r->value, RoleName::verifiable()))],
        ]);
        $status = $filters['status'] ?? VerificationStatus::Pending->value;

        $verifications = Verification::query()
            ->with(['user:id,name,email', 'user.profile'])
            ->where('status', $status)
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($status === VerificationStatus::Pending->value, fn ($q) => $q->oldest('id'), fn ($q) => $q->latest('id'))
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Verification $v) => [
                'id' => $v->id,
                'name' => $v->user->name,
                'email' => $v->user->email,
                'location' => $v->user->profile?->shortLocation(),
                'business_name' => $v->user->profile?->business_name,
                'role' => ['value' => $v->role->value, 'label' => $v->role->label()],
                'status' => $v->status->value,
                'id_type' => $v->id_type->label(),
                'submitted_at' => $v->created_at?->toIso8601String(),
                'reviewed_at' => $v->reviewed_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Verifications/Index', [
            'verifications' => $verifications,
            'filters' => ['status' => $status, 'role' => $filters['role'] ?? ''],
            'statusOptions' => array_map(fn (VerificationStatus $s) => ['value' => $s->value, 'label' => $s->label()], VerificationStatus::cases()),
            'roleOptions' => array_map(fn (RoleName $r) => ['value' => $r->value, 'label' => $r->label()], RoleName::verifiable()),
            'pendingCount' => Verification::status(VerificationStatus::Pending)->count(),
        ]);
    }

    public function show(Request $request, Verification $verification): Response
    {
        $verification->load(['user.profile', 'user.roles', 'reviewer:id,name']);
        $user = $verification->user;
        $profile = $user->profile;

        $previous = $user->verifications()
            ->with('reviewer:id,name')
            ->where('id', '!=', $verification->id)
            ->latest('id')
            ->get()
            ->map(fn (Verification $v) => self::summary($v));

        return Inertia::render('Admin/Verifications/Show', [
            'verification' => [
                ...self::summary($verification),
                'id_number' => $verification->id_number,
                'document_name' => $verification->document_name,
                'document_url' => route('admin.verifications.document', $verification),
                'document_is_pdf' => str_ends_with(strtolower($verification->document_path), '.pdf'),
                'applicant_note' => $verification->applicant_note,
                'is_mine' => $verification->user_id === $request->user()->id,
            ],
            'person' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->displayPhone(),
                'status' => $user->isSuspended() ? 'suspended' : 'active',
                'still_has_role' => $user->hasRole($verification->role),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'profile' => self::presentProfile($profile),
            'previous' => $previous,
        ]);
    }

    public function approve(ReviewVerificationRequest $request, Verification $verification, VerificationService $verifications): RedirectResponse
    {
        $verifications->approve($request->user(), $verification, $request->validated('note'));

        return redirect()->route('admin.verifications.index')
            ->with('success', "{$verification->user->name} is now verified as ".strtolower($verification->role->label()).'.');
    }

    public function reject(ReviewVerificationRequest $request, Verification $verification, VerificationService $verifications): RedirectResponse
    {
        $verifications->reject($request->user(), $verification, $request->validated('note'));

        return redirect()->route('admin.verifications.index')->with('success', 'Verification not approved. The person has been told why.');
    }

    public function revoke(ReviewVerificationRequest $request, Verification $verification, VerificationService $verifications): RedirectResponse
    {
        $verifications->revoke($request->user(), $verification, $request->validated('note'));

        return back()->with('success', 'Verification removed. The person has been told why.');
    }

    public function document(Verification $verification, VerificationService $verifications)
    {
        return $verifications->documentResponse($verification);
    }

    /** Also used on the admin user page. */
    public static function summary(Verification $v): array
    {
        return [
            'id' => $v->id,
            'role' => ['value' => $v->role->value, 'label' => $v->role->label()],
            'status' => $v->status->value,
            'status_label' => $v->status->label(),
            'id_type' => $v->id_type->label(),
            'id_number_masked' => $v->maskedIdNumber(),
            'submitted_at' => $v->created_at?->toIso8601String(),
            'reviewed_at' => $v->reviewed_at?->toIso8601String(),
            'reviewer' => $v->reviewer?->name,
            'review_note' => $v->review_note,
        ];
    }

    public static function presentProfile(?\App\Models\Profile $profile): ?array
    {
        if (! $profile) {
            return null;
        }

        return [
            'region' => $profile->region?->label(),
            'town' => $profile->town,
            'address' => $profile->address,
            'gps_address' => $profile->gps_address,
            'business_name' => $profile->business_name,
            'business_registration_number' => $profile->business_registration_number,
            'bio' => $profile->bio,
        ];
    }
}
