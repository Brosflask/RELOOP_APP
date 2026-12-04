<?php

namespace App\Models;

use App\Enums\ActivitySharing;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use Database\Factories\UserFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

/**
 * A Reloop account. Roles live in roles / role_user (many-to-many), never in
 * a column on this table, so one person can be e.g. a household and a buyer.
 *
 * Contract used by other modules: roles(), hasRole(RoleName|string),
 * hasAnyRole(), assignRole() (chainable), and the `role:` route middleware.
 * Profile and verification: profile, isVerifiedFor(RoleName|string), and the
 * `verified_role:` route middleware.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** New accounts are asked before their activity is shown in Community. */
    protected $attributes = ['activity_sharing' => 'ask'];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    /** Never mass-assignable: active_role (use switchRole), suspended_at (admin only), verification stamps. */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'active_role' => RoleName::class,
            'activity_sharing' => ActivitySharing::class,
            'password' => 'hashed',
        ];
    }

    // ── Roles ────────────────────────────────────────────────────────────

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot('assigned_by')->withTimestamps();
    }

    public function hasRole(RoleName|string $role): bool
    {
        $value = $role instanceof RoleName ? $role->value : $role;

        return in_array($value, $this->roleNames(), true);
    }

    /** @param  iterable<RoleName|string>  $roles */
    public function hasAnyRole(iterable $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Recycled materials (raw-material listings) are a trade market between
     * recyclers and artisans. Everyone else only sees finished products.
     */
    public function canSeeRawMaterials(): bool
    {
        return $this->hasAnyRole([RoleName::Artisan, RoleName::Recycler, RoleName::Admin]);
    }

    /** @return list<string> */
    public function roleNames(): array
    {
        return $this->roles->map(fn (Role $role) => $role->name->value)->values()->all();
    }

    /** Give roles to this user. Safe to call twice. Returns $this so it chains after create(). */
    public function assignRole(RoleName|string ...$roles): static
    {
        $ids = array_map(fn ($roleName) => Role::for($roleName)->id, $roles);
        $this->roles()->syncWithoutDetaching($ids);
        $this->unsetRelation('roles');

        return $this;
    }

    public function removeRole(RoleName|string $role): static
    {
        $this->roles()->detach(Role::for($role)->id);
        $this->unsetRelation('roles');

        if ($this->active_role?->value === ($role instanceof RoleName ? $role->value : $role)) {
            $this->forceFill(['active_role' => null])->save();
        }

        return $this;
    }

    // ── Profile and verification ─────────────────────────────────────────

    protected static function booted(): void
    {
        // Rows go by cascade; the uploaded ID documents must go too.
        static::deleted(function (User $user) {
            Storage::disk('local')->deleteDirectory("verifications/{$user->id}");
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
        });
    }

    /** Public URL of the profile picture, or null (the app then shows initials). */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(Verification::class);
    }

    /**
     * True when an admin has approved this person for the role. Roles that
     * need no verification (household, buyer, admin) are always true, so
     * other modules can call this for any role without special cases.
     */
    public function isVerifiedFor(RoleName|string $role): bool
    {
        $role = $role instanceof RoleName ? $role : RoleName::tryFrom($role);

        if ($role === null || ! $this->hasRole($role)) {
            return false;
        }
        if (! $role->requiresVerification()) {
            return true;
        }

        return $this->verifications()->forRole($role)->status(VerificationStatus::Approved)->exists();
    }

    /** The newest verification attempt for a role, or null if they never applied. */
    public function latestVerificationFor(RoleName|string $role): ?Verification
    {
        return $this->verifications()->forRole($role)->latest('id')->first();
    }

    // ── Role switching ───────────────────────────────────────────────────

    /** The dashboard the user is looking at now. Falls back to the first role they still hold. */
    public function activeRole(): ?RoleName
    {
        if ($this->active_role && $this->hasRole($this->active_role)) {
            return $this->active_role;
        }

        $first = $this->roles->sortBy('id')->first();

        return $first?->name;
    }

    /**
     * Switch dashboards. Only to a role the user really holds; this changes
     * the view, not permissions (routes and policies still call hasRole()).
     *
     * @throws AuthorizationException
     */
    public function switchRole(RoleName|string $role): void
    {
        $role = $role instanceof RoleName ? $role : RoleName::tryFrom($role);

        if ($role === null || ! $this->hasRole($role)) {
            throw new AuthorizationException('You do not have that role.');
        }

        $this->forceFill(['active_role' => $role])->save();
    }

    // ── Account state ────────────────────────────────────────────────────

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function suspend(): void
    {
        $this->forceFill(['suspended_at' => now()])->save();
    }

    public function reinstate(): void
    {
        $this->forceFill(['suspended_at' => null])->save();
    }

    /**
     * Ghana numbers are stored as 233XXXXXXXXX (the MSISDN format MTN MoMo
     * expects), whether typed as 024 123 4567, +233 24 123 4567 or 233241234567.
     */
    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => static::normalisePhone($value));
    }

    /** 233241234567 -> "024 123 4567", for showing in forms. */
    public function displayPhone(): ?string
    {
        if (! $this->phone || ! preg_match('/^233(\d{2})(\d{3})(\d{4})$/', $this->phone, $matches)) {
            return $this->phone;
        }

        return "0{$matches[1]} {$matches[2]} {$matches[3]}";
    }

    public static function normalisePhone(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '233'.substr($digits, 1);
        }

        return $digits;
    }
}
