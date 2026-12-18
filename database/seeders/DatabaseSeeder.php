<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seeders = [
            RoleSeeder::class,
            AdminUserSeeder::class,
        ];

        // Production hanya butuh role + 1 admin utama dari .env; data demo khusus local/testing.
        if (! app()->isProduction()) {
            $seeders[] = DemoPesantrenSeeder::class;
        }

        $this->call($seeders);
    }
}
