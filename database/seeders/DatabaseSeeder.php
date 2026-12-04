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

        // Demo accounts and one plastic journey, for local and staging only.
        if (filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOL) && ! app()->isProduction()) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
