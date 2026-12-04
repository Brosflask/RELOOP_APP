<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Developer 1: the owner's choice for one activity: shown in the feed (shared) or kept private (skipped).
class ActivityShare extends Model
{
    public const SHARED = 'shared';

    public const SKIPPED = 'skipped';

    protected $fillable = ['user_id', 'subject_type', 'subject_id', 'decision'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
