<?php

namespace Database\Seeders;

use App\Models\Principal;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Seeds a sample principal hierarchy so the demo accounts have somewhere to
 * belong. Safe to re-run: records are matched by their unique code.
 */
class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $principal = Principal::firstOrCreate(
            ['code' => 'PRN-001'],
            [
                'name' => 'Yayasan Sekolah',
                'email' => 'hello@example.com',
                'is_active' => true,
            ],
        );

        foreach ([
            'TNT-001' => 'Unit TK',
            'TNT-002' => 'Unit SD',
            'TNT-003' => 'Unit SMP',
            'TNT-002' => 'Unit SMA',

        ] as $code => $name) {
            Tenant::firstOrCreate(
                ['principal_id' => $principal->id, 'code' => $code],
                ['name' => $name, 'is_active' => true],
            );
        }
    }
}
