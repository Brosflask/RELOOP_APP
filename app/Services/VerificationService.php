<?php

namespace App\Services;

use App\Enums\IdDocumentType;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Models\Verification;
use App\Notifications\VerificationReviewed;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Developer 1. Admin checks of collectors, recyclers and artisans.
 *
 *   submit()  the person sends an ID document for one role      -> pending
 *   approve() an admin accepts it                                -> approved
 *   reject()  an admin turns it down, with a reason              -> rejected
 *   revoke()  an admin withdraws an approval, with a reason      -> revoked
 *
 * Rules: one pending or approved verification per person and role; only
 * pending ones can be reviewed; nobody reviews their own; every change is in
 * the audit log in the same transaction. Documents live on the private
 * 'local' disk and are only streamed to the owner and to admins.
 */
class VerificationService
{
    public const DISK = 'local';

    public function __construct(private readonly AuditService $audit)
    {
    }

    public function submit(User $user, RoleName $role, IdDocumentType $idType, string $idNumber, UploadedFile $document, ?string $note = null): Verification
    {
        if (! $role->requiresVerification()) {
            throw new BusinessRuleException('The '.$role->label().' role does not need verification.', 'role');
        }
        if (! $user->hasRole($role)) {
            throw new BusinessRuleException('Add the '.$role->label().' role to your account first.', 'role');
        }
        if (! $user->profile?->hasLocation()) {
            throw new BusinessRuleException('Fill in your region, town and address in your profile first.', 'role');
        }
        if ($role === RoleName::Recycler && blank($user->profile->business_name)) {
            throw new BusinessRuleException('Add your company name to your profile first.', 'role');
        }

        $path = $document->storeAs(
            "verifications/{$user->id}",
            Str::uuid().'.'.strtolower($document->extension() ?: 'bin'),
            self::DISK,
        );

        try {
            return DB::transaction(function () use ($user, $role, $idType, $idNumber, $document, $note, $path) {
                // Serialise submissions per person so two clicks can't create two pending rows.
                User::whereKey($user->id)->lockForUpdate()->first();

                $open = $user->verifications()->forRole($role)
                    ->whereIn('status', [VerificationStatus::Pending->value, VerificationStatus::Approved->value])
                    ->first();

                if ($open) {
                    throw new BusinessRuleException($open->status === VerificationStatus::Approved
                        ? 'You are already verified as '.strtolower($role->label()).'.'
                        : 'Your '.strtolower($role->label()).' verification is already waiting for review.', 'role');
                }

                $verification = $user->verifications()->create([
                    'role' => $role,
                    'status' => VerificationStatus::Pending,
                    'id_type' => $idType,
                    'id_number' => strtoupper(trim($idNumber)),
                    'document_path' => $path,
                    'document_name' => Str::limit($document->getClientOriginalName(), 250, ''),
                    'applicant_note' => $note,
                ]);

                $this->audit->record($user->id, 'verification.submitted', $verification, [
                    'user_id' => $user->id,
                    'role' => $role,
                    'id_type' => $idType,
                ]);

                return $verification;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);
            throw $exception;
        }
    }

    public function approve(User $admin, Verification $verification, ?string $note = null): void
    {
        $this->review($admin, $verification, VerificationStatus::Approved, $note);
    }

    public function reject(User $admin, Verification $verification, string $reason): void
    {
        $this->review($admin, $verification, VerificationStatus::Rejected, $reason);
    }

    public function revoke(User $admin, Verification $verification, string $reason): void
    {
        $this->assertNotOwn($admin, $verification);

        DB::transaction(function () use ($admin, $verification, $reason) {
            $locked = Verification::whereKey($verification->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== VerificationStatus::Approved) {
                throw new BusinessRuleException('Only an approved verification can be removed.');
            }

            $locked->forceFill([
                'status' => VerificationStatus::Revoked,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_note' => $reason,
            ])->save();

            $this->audit->record($admin->id, 'verification.revoked', $locked, [
                'user_id' => $locked->user_id,
                'role' => $locked->role,
                'reason' => $reason,
            ]);

            $verification->setRawAttributes($locked->getAttributes(), true);
        });

        $verification->user->notify(new VerificationReviewed($verification));
    }

    /** Stream the uploaded document. Callers must authorize first (owner or admin). */
    public function documentResponse(Verification $verification)
    {
        $disk = Storage::disk(self::DISK);

        abort_unless($disk->exists($verification->document_path), 404);

        return $disk->response($verification->document_path, $verification->document_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function review(User $admin, Verification $verification, VerificationStatus $to, ?string $note): void
    {
        $this->assertNotOwn($admin, $verification);

        DB::transaction(function () use ($admin, $verification, $to, $note) {
            $locked = Verification::whereKey($verification->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== VerificationStatus::Pending) {
                throw new BusinessRuleException('This verification has already been reviewed.');
            }

            $locked->forceFill([
                'status' => $to,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ])->save();

            $this->audit->record($admin->id, 'verification.'.$to->value, $locked, array_filter([
                'user_id' => $locked->user_id,
                'role' => $locked->role,
                'note' => $note,
            ]));

            $verification->setRawAttributes($locked->getAttributes(), true);
        });

        $verification->user->notify(new VerificationReviewed($verification));
    }

    private function assertNotOwn(User $admin, Verification $verification): void
    {
        if ($verification->user_id === $admin->id) {
            throw new BusinessRuleException('Another admin has to review your own verification.');
        }
    }
}
