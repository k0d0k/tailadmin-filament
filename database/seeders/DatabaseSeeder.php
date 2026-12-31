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
            MenuSeeder::class,
            OrganizationSeeder::class,
            AdminUserSeeder::class,
        ]);
        $this->call(MenusTableSeeder::class);
        $this->call(LevelTableSeeder::class);
        $this->call(KelasTableSeeder::class);
    }
}
