<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Support\Tenancy\TenantProvisioner;
use Illuminate\Console\Command;
use Throwable;

/**
 * Runs the tenant migrations against a tenant database. The `tenant`
 * connection keeps no static database, so it is pointed at the target tenant
 * at runtime before migrating.
 */
class TenantMigrateCommand extends Command
{
    protected $signature = 'tenant:migrate {tenant? : Tenant slug, or all provisioned tenants when omitted}';

    protected $description = 'Run the tenant migrations against a tenant database';

    public function handle(TenantProvisioner $provisioner): int
    {
        $query = Tenant::query();

        if ($slug = $this->argument('tenant')) {
            $query->where('slug', $slug);
        } else {
            $query->whereNotNull('provisioned_at');
        }

        $tenants = $query->get();

        if ($tenants->isEmpty()) {
            $this->info('Tidak ada tenant untuk dimigrasi.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($tenants as $tenant) {
            try {
                $provisioner->migrateTenant($tenant);
                $this->info("✔ {$tenant->name}: migrasi tenant selesai.");
            } catch (Throwable $exception) {
                $failed = true;
                $this->error("✘ {$tenant->name}: {$exception->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
