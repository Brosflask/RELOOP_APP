<?php

namespace App\Services\Admin;

use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

/**
 * Admin user management: suspend, reinstate, grant and remove roles.
 * Every change is written to the audit log in the same transaction.
 *
 * Safety rules:
 * - An admin cannot suspend themselves or remove their own admin role.
 * - The platform always keeps at least one active admin.
 * - Suspending signs the person out everywhere straight away.
 */
class UserAdminService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function suspend(User $admin, User $user, string $reason): void
    {
        if ($user->is($admin)) {
            throw new BusinessRuleException('You cannot suspend your own account.');
        }
        if ($user->isSuspended()) {
            throw new BusinessRuleException('This account is already suspended.');
        }
        if ($user->hasRole(RoleName::Admin) && $this->activeAdminCount() <= 1) {
            throw new BusinessRuleException('This is the only active admin. Make someone else an admin first.');
        }

        DB::transaction(function () use ($admin, $user, $reason) {
            $user->forceFill(['suspended_at' => now(), 'remember_token' => null])->save();
            $this->signOutEverywhere($user);
            $this->audit->record($admin->id, 'user.suspended', $user, ['reason' => $reason]);
        });
    }

    public function reinstate(User $admin, User $user, ?string $note = null): void
    {
        if (! $user->isSuspended()) {
            throw new BusinessRuleException('This account is not suspended.');
        }

        DB::transaction(function () use ($admin, $user, $note) {
            $suspendedAt = $user->suspended_at;
            $user->reinstate();
            $this->audit->record($admin->id, 'user.reinstated', $user, array_filter([
                'suspended_since' => $suspendedAt?->toIso8601String(),
                'note' => $note,
            ]));
        });
    }

    public function grantRole(User $admin, User $user, RoleName $role): void
    {
        if ($user->hasRole($role)) {
            throw new BusinessRuleException('This person already has the '.$role->label().' role.', 'role');
        }

        DB::transaction(function () use ($admin, $user, $role) {
            // Keep the dashboard they are on now; a new role must not take over their view.
            if ($user->active_role === null && ($current = $user->activeRole()) !== null) {
                $user->forceFill(['active_role' => $current])->save();
            }

            $user->roles()->attach(Role::for($role)->id, ['assigned_by' => $admin->id]);
            $user->unsetRelation('roles');
            $this->audit->record($admin->id, 'user.role_granted', $user, ['role' => $role->value]);
        });
    }

    public function removeRole(User $admin, User $user, RoleName $role): void
    {
        if (! $user->hasRole($role)) {
            throw new BusinessRuleException('This person does not have the '.$role->label().' role.', 'role');
        }
        if ($role === RoleName::Admin && $user->is($admin)) {
            throw new BusinessRuleException('You cannot remove your own admin role.', 'role');
        }
        if ($role === RoleName::Admin && ! $user->isSuspended() && $this->activeAdminCount() <= 1) {
            throw new BusinessRuleException('This is the only active admin. Make someone else an admin first.', 'role');
        }

        DB::transaction(function () use ($admin, $user, $role) {
            $user->removeRole($role);
            $this->audit->record($admin->id, 'user.role_removed', $user, ['role' => $role->value]);
        });
    }

    private function activeAdminCount(): int
    {
        return User::query()
            ->whereNull('suspended_at')
            ->whereHas('roles', fn ($query) => $query->where('name', RoleName::Admin->value))
            ->count();
    }

    /** Ends every session for the user (database session driver) so a suspension takes effect at once. */
    private function signOutEverywhere(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
