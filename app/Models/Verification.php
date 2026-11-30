<?php

namespace App\Models;

use App\Enums\IdDocumentType;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use Database\Factories\VerificationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Developer 1. One request to be verified for one role. Created and changed
 * only through App\Services\VerificationService.
 */
class Verification extends Model
{
    /** @use HasFactory<VerificationFactory> */
    use HasFactory;

    /** Nothing here is mass-assignable from a request; the service sets every field. */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'role' => RoleName::class,
            'status' => VerificationStatus::class,
            'id_type' => IdDocumentType::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeForRole(Builder $query, RoleName|string $role): void
    {
        $query->where('role', $role instanceof RoleName ? $role->value : $role);
    }

    public function scopeStatus(Builder $query, VerificationStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /** "GHA-7123" style ending of the ID number, for lists. */
    public function maskedIdNumber(): string
    {
        $n = $this->id_number;

        return strlen($n) <= 4 ? $n : str_repeat('•', min(strlen($n) - 4, 8)).substr($n, -4);
    }
}
