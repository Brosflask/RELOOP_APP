<?php

namespace App\Http\Controllers\Profile;

use App\Enums\IdDocumentType;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\SubmitVerificationRequest;
use App\Models\Verification;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Developer 1. A person sends their ID for a role and can view what they sent. */
class VerificationController extends Controller
{
    public function store(SubmitVerificationRequest $request, VerificationService $verifications): RedirectResponse
    {
        $role = RoleName::from($request->validated('role'));

        $verifications->submit(
            $request->user(),
            $role,
            IdDocumentType::from($request->validated('id_type')),
            $request->validated('id_number'),
            $request->file('document'),
            $request->validated('note'),
        );

        return back()->with('success', 'Thanks. An admin will check your '.strtolower($role->label()).' documents soon.');
    }

    public function document(Request $request, Verification $verification, VerificationService $verifications)
    {
        abort_unless($verification->user_id === $request->user()->id, 403);

        return $verifications->documentResponse($verification);
    }
}
