<?php

namespace App\Notifications;

use App\Enums\VerificationStatus;
use App\Models\Verification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Developer 1. Tells a person an admin approved, rejected or removed their verification. */
class VerificationReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Verification $verification) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $role = strtolower($this->verification->role->label());

        [$title, $body] = match ($this->verification->status) {
            VerificationStatus::Approved => ["You're verified as {$role}", 'Buyers and partners will now see you as verified.'],
            VerificationStatus::Rejected => ["Your {$role} verification was not approved", $this->verification->review_note ?? 'See your profile for details.'],
            VerificationStatus::Revoked => ["Your {$role} verification was removed", $this->verification->review_note ?? 'See your profile for details.'],
            default => ["Your {$role} verification was updated", ''],
        };

        return [
            'type' => 'verification_update',
            'title' => $title,
            'body' => $body,
            'verification_id' => $this->verification->id,
            'role' => $this->verification->role->value,
            'status' => $this->verification->status->value,
        ];
    }
}
