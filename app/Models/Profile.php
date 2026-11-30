<?php

namespace App\Models;

use App\Enums\GhanaRegion;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Developer 1. Location and business details of one user. Read it with $user->profile. */
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'region',
        'town',
        'address',
        'gps_address',
        'business_name',
        'business_registration_number',
        'bio',
    ];

    protected function casts(): array
    {
        return ['region' => GhanaRegion::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Enough to find the person: region, town and a street address. */
    public function hasLocation(): bool
    {
        return $this->region !== null && filled($this->town) && filled($this->address);
    }

    /** "Madina, Greater Accra" for cards and lists. */
    public function shortLocation(): ?string
    {
        $parts = array_filter([$this->town, $this->region?->label()]);

        return $parts ? implode(', ', $parts) : null;
    }
}
