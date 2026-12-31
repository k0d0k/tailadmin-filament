<?php

namespace Modules\Level\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul Level (Modular Native).
 *
 * Modul hasil CRUD Generator ini mendaftarkan migrasi pusatnya sendiri.
 * Migrasi pusat modul ini dimuat otomatis oleh provider.
 */
class LevelServiceProvider extends ServiceProvider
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
