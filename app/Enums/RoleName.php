<?php

namespace App\Enums;

/**
 * Every role a Reloop account can hold. Stored as a string in roles.name.
 *
 * A user can hold several roles at once (for example household + buyer)
 * and switch between the matching dashboards. Switching only changes which
 * dashboard is shown; every route and policy still checks hasRole().
 */
enum RoleName: string
{
    case Household = 'household';
    case Collector = 'collector';
    case Recycler = 'recycler';
    case Artisan = 'artisan';
    case Buyer = 'buyer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Household => 'Household',
            self::Collector => 'Waste collector',
            self::Recycler => 'Recycling company',
            self::Artisan => 'Artisan',
            self::Buyer => 'Buyer',
            self::Admin => 'Administrator',
        };
    }

    /** Named route of the dashboard this role lands on (routes owned by each module). */
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Household => 'household.collections.index',
            self::Collector => 'collector.dashboard',
            self::Recycler => 'recycler.dashboard',
            self::Artisan => 'artisan.dashboard',
            self::Buyer => 'buyer.dashboard',
            self::Admin => 'admin.home',
        };
    }

    /**
     * Roles that need an admin to check the person's documents before the
     * rest of the platform trusts them (they handle material or sell).
     */
    public function requiresVerification(): bool
    {
        return in_array($this, [self::Collector, self::Recycler, self::Artisan], true);
    }

    /** @return list<self> */
    public static function verifiable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $role) => $role->requiresVerification()));
    }

    /** Roles a person may pick for themselves at registration. Admin is never self-assigned. */
    public static function selfAssignable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $role) => $role !== self::Admin));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
