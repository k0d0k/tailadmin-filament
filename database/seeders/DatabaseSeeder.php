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
        $this->call([
            RolePermissionSeeder::class,
            MenusTableSeeder::class,
            OrganizationSeeder::class,
            AdminUserSeeder::class,
            LevelSeeder::class,
            KelasSeeder::class,
        ]);
    }
}
