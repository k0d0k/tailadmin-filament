<?php

namespace Modules\Rombel\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul Rombel (Modular Native).
 *
 * Modul hasil CRUD Generator ini mendaftarkan migrasi pusatnya sendiri.
 * Migrasi modul ini berada di Database/Migrations/Tenant dan dijalankan saat provisi tenant.
 */
class RombelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
