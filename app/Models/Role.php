<?php

namespace App\Models;

use App\Enums\RoleName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $fillable = ['name', 'label'];

    protected function casts(): array
    {
        return ['name' => RoleName::class];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('assigned_by')->withTimestamps();
    }

    /** Find the row for a role, creating it on first use (names are limited to RoleName). */
    public static function for(RoleName|string $role): self
    {
        $role = $role instanceof RoleName ? $role : RoleName::from($role);

        return static::firstOrCreate(['name' => $role->value], ['label' => $role->label()]);
    }
}
