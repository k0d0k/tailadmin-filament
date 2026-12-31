<?php

namespace Modules\Rombel\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul Rombel (Modular Native).
 *
 * Modul hasil CRUD Generator ini mendaftarkan migrasi pusatnya sendiri.
 * Migrasi pusat modul ini dimuat otomatis oleh provider.
 */
class RombelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
