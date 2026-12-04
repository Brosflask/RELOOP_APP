<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminSeeder::class,
        ]);

        // Demo accounts and one plastic journey: local and staging, or a live
        // site where the team turned it on for a presentation (see DemoDataSeeder).
        if (filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOL)) {
            if ($reason = DemoDataSeeder::refusalReason()) {
                $this->command?->warn('Skipping demo data: '.$reason);
            } else {
                $this->call(DemoDataSeeder::class);
            }
        }
    }
}
