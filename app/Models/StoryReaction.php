<?php

namespace App\Models;

use App\Enums\StoryReactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Developer 1: one person's quick reaction to one story.
class StoryReaction extends Model
{
    protected $fillable = ['story_id', 'user_id', 'reaction'];

    protected function casts(): array
    {
        return ['reaction' => StoryReactionType::class];
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
