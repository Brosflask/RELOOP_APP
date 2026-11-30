<?php

namespace App\Enums;

/** Developer 1. Where an account's verification for one role stands. */
enum VerificationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for review',
            self::Approved => 'Verified',
            self::Rejected => 'Not approved',
            self::Revoked => 'Verification removed',
        };
    }
}
