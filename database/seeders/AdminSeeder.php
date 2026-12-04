<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * First administrator, from .env (never hard-coded):
 *   ADMIN_NAME="Reloop Admin"  ADMIN_EMAIL=...  ADMIN_PASSWORD=...
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            if (app()->isProduction()) {
                throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD before seeding production.');
            }
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set: skipping admin account.');

            return;
        }

        $admin = User::firstOrNew(['email' => $email]);
        if (! $admin->exists) {
            $admin->fill(['name' => env('ADMIN_NAME', 'Reloop Admin'), 'password' => $password]);
            $admin->email_verified_at = now();
            $admin->save();
        }

        $admin->assignRole(RoleName::Admin);

        if ($admin->active_role === null) {
            $admin->switchRole(RoleName::Admin);
        }
    }
}
