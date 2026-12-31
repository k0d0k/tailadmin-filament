<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ExportTableSeeder extends Command
{
    protected $signature = 'db:export-seeder
        {table : Nama tabel database}
        {--class= : Nama class Seeder}
        {--namespace=Database\Seeders : Namespace Seeder}
        {--path= : Lokasi file Seeder}
        {--key=id : Primary key}
        {--force : Timpa file jika sudah ada}';

    protected $description = 'Export database table into Laravel Seeder';

    public function handle(): int
    {
        $table = $this->argument('table');

        $class = $this->option('class')
            ?: Str::studly(Str::singular($table)) . 'Seeder';

        $namespace = trim($this->option('namespace'), '\\');

        $path = $this->option('path')
            ?: database_path("seeders/{$class}.php");

        $key = $this->option('key');

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            $this->error('Nama tabel tidak valid.');
            return self::FAILURE;
        }

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $class)) {
            $this->error('Nama class tidak valid.');
            return self::FAILURE;
        }

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $key)) {
            $this->error('Primary key tidak valid.');
            return self::FAILURE;
        }

        if (!DB::getSchemaBuilder()->hasTable($table)) {
            $this->error("Tabel {$table} tidak ditemukan.");
            return self::FAILURE;
        }

        $rows = DB::table($table)
            ->orderBy($key)
            ->get();

        if ($rows->isEmpty()) {
            $this->warn("Tabel {$table} tidak memiliki data.");
            return self::SUCCESS;
        }

        $data = $rows->map(fn ($row) => (array) $row)->all();

        $export = var_export($data, true);

        $content = <<<PHP
<?php

namespace {$namespace};

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class {$class} extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('{$table}')->insert(
            {$export}
        );
    }
}

PHP;

        if (File::exists($path) && !$this->option('force')) {
            if (!$this->confirm("File {$path} sudah ada. Timpa?")) {
                $this->info('Export dibatalkan.');
                return self::SUCCESS;
            }
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $content);

        $this->info("Seeder berhasil dibuat: {$path}");
        $this->info("Total data: {$rows->count()}");

        return self::SUCCESS;
    }
}
