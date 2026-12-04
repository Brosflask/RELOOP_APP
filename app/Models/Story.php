<?php

namespace App\Models;

use App\Enums\StoryBackground;
use App\Enums\StoryFont;
use App\Enums\StoryKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Developer 1: a story someone shared. Live for 24 hours (expires_at), then
 * hidden; `php artisan model:prune` deletes it and its photo two days later.
 */
class Story extends Model
{
    use HasFactory, Prunable;

    public const LIFETIME_HOURS = 24;

    protected $fillable = ['user_id', 'kind', 'body', 'background', 'font', 'image_path', 'caption', 'listing_id', 'expires_at'];

    protected function casts(): array
    {
        return [
            'kind' => StoryKind::class,
            'background' => StoryBackground::class,
            'font' => StoryFont::class,
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(StoryView::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(StoryReaction::class);
    }

    /** Stories still showing (not yet 24 hours old). */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }

    public function isLive(): bool
    {
        return $this->expires_at->isFuture();
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    /** Expired for more than two days: removed by `model:prune`. */
    public function prunable(): Builder
    {
        return static::where('expires_at', '<=', now()->subDays(2));
    }

    protected function pruning(): void
    {
        if ($this->image_path) {
            Storage::disk('public')->delete($this->image_path);
        }
    }
}
