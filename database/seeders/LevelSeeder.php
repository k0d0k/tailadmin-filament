<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LevelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rows = array (
  0 => 
  array (
    'id' => '01a2c95a-cb48-7887-ac13-a4d3788eb731',
    'slug' => 'tkra',
    'name' => '{"id":"TK\\/PAUD","en":"Kindergarten","ar":"\\u0631\\u0648\\u0636\\u0629 \\u0627\\u0644\\u0623\\u0637\\u0641\\u0627\\u0644"}',
    'created_at' => '2026-12-30 23:48:20',
    'updated_at' => '2026-12-30 23:48:55',
    'created_by' => 3,
    'updated_by' => 3,
  ),
  1 => 
  array (
    'id' => '01a2c95a-f139-7262-9236-1883087da23c',
    'slug' => 'sd',
    'name' => '{"id":"SD","en":"Elementary School","ar":"\\u0627\\u0644\\u0645\\u062f\\u0631\\u0633\\u0629 \\u0627\\u0644\\u0627\\u0628\\u062a\\u062f\\u0627\\u0626\\u064a\\u0629"}',
    'created_at' => '2026-12-30 23:48:30',
    'updated_at' => '2026-12-31 00:23:39',
    'created_by' => 3,
    'updated_by' => 3,
  ),
  2 => 
  array (
    'id' => '01a2c95b-10ef-74a7-a697-c114cdbc39ca',
    'slug' => 'smp',
    'name' => '{"id":"SMP\\/MTs","en":"Junior High School","ar":"\\u0627\\u0644\\u0652\\u0645\\u064e\\u062f\\u0652\\u0631\\u064e\\u0633\\u064e\\u0629\\u064f \\u0627\\u0644\\u062b\\u064e\\u0651\\u0627\\u0646\\u064e\\u0648\\u0650\\u064a\\u064e\\u0651\\u0629\\u064f"}',
    'created_at' => '2026-12-30 23:48:38',
    'updated_at' => '2026-12-31 00:43:07',
    'created_by' => 3,
    'updated_by' => 3,
  ),
  3 => 
  array (
    'id' => '01a2c95b-3244-7a10-9679-33fac46f31f2',
    'slug' => 'sma',
    'name' => '{"id":"SMA\\/MA","en":"Senior High School","ar":"\\u0627\\u0644\\u0652\\u0645\\u064e\\u062f\\u0652\\u0631\\u064e\\u0633\\u064e\\u0629\\u064f \\u0627\\u0644\\u0652\\u0639\\u064e\\u0627\\u0644\\u0650\\u064a\\u064e\\u0629\\u064f"}',
    'created_at' => '2026-12-30 23:48:46',
    'updated_at' => '2026-12-31 00:36:26',
    'created_by' => 3,
    'updated_by' => 3,
  ),
);

        // Match by primary key so re-seeding stays idempotent.
        foreach ($rows as $row) {
            $id = $row['id'];
            unset($row['id']);

            DB::table('levels')->updateOrInsert(['id' => $id], $row);
        }
    }
}
