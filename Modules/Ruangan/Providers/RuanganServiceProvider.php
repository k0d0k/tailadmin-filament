<?php

namespace Modules\Ruangan\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * ServiceProvider modul Ruangan (Modular Native).
 *
 * Modul hasil CRUD Generator ini mendaftarkan migrasi pusatnya sendiri.
 * Migrasi modul ini berada di Database/Migrations/Tenant, dijalankan pada tenant aktif saat modul dibuat dan diulang saat provisi tenant.
 */
class RuanganServiceProvider extends ServiceProvider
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
