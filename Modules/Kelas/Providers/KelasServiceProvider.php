<?php

namespace Modules\Kelas\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul Kelas (Modular Native).
 *
 * Modul hasil CRUD Generator ini mendaftarkan migrasi pusatnya sendiri.
 * Migrasi modul ini berada di Database/Migrations/Tenant dan dijalankan saat provisi tenant.
 */
class KelasServiceProvider extends ServiceProvider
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
