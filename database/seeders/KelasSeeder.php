<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KelasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rows = array (
  0 => 
  array (
    'id' => '01a2c962-ca89-70b8-8dbe-9c7b54e806a4',
    'slug' => 'kelompok-bermain',
    'level_id' => '01a2c95a-cb48-7887-ac13-a4d3788eb731',
    'name' => '{"id":"Kelompok Bermain","en":"Playgroup","ar":"\\u0645\\u062c\\u0645\\u0648\\u0639\\u0629 \\u0627\\u0644\\u0644\\u0639\\u0628"}',
    'created_at' => '2026-12-30 23:57:04',
    'updated_at' => '2026-12-31 00:38:24',
    'created_by' => 3,
    'updated_by' => 3,
  ),
  1 => 
  array (
    'id' => '01a2c989-209d-78e1-bdc9-0bb37459ff70',
    'slug' => 'tka-a',
    'level_id' => '01a2c95a-cb48-7887-ac13-a4d3788eb731',
    'name' => '{"id":"TKA A","en":"Kindergarten A","ar":"\\u0631\\u0648\\u0636\\u0629 \\u0623\\u0637\\u0641\\u0627\\u0644 (\\u0623)"}',
    'created_at' => '2026-12-31 00:38:56',
    'updated_at' => '2026-12-31 00:41:41',
    'created_by' => 3,
    'updated_by' => 3,
  ),
  2 => 
  array (
    'id' => '01a2c98a-7f83-73e7-ba5c-5efc90719223',
    'slug' => 'tka-b',
    'level_id' => '01a2c95a-cb48-7887-ac13-a4d3788eb731',
    'name' => '{"id":"TKA B","en":"Kindergarten B","ar":"\\u0631\\u0648\\u0636\\u0629 \\u0623\\u0637\\u0641\\u0627\\u0644 (\\u0628)"}',
    'created_at' => '2026-12-31 00:40:26',
    'updated_at' => '2026-12-31 00:40:26',
    'created_by' => 3,
    'updated_by' => 3,
  ),
);

        // Match by primary key so re-seeding stays idempotent.
        foreach ($rows as $row) {
            $id = $row['id'];
            unset($row['id']);

            DB::table('kelas')->updateOrInsert(['id' => $id], $row);
        }
    }
}
