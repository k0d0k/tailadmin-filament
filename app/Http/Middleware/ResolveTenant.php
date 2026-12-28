<?php

namespace App\Http\Middleware;

use App\Models\Principal;
use App\Models\Tenant;
use App\Support\Tenancy\TenantDatabase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Resolves the active principal (mitra) and tenant (cabang) for the current
 * request and points the `tenant` connection at the tenant database. The
 * resolved models are bound into the container as `active_principal` and
 * `active_tenant` so the rest of the application can read them.
 *
 * Resolution order:
 *   1. the tenant the signed in user belongs to (fixed);
 *   2. for principal (central) users, the principal & tenant chosen from the
 *      topbar switcher, falling back to the user's principal and its first
 *      tenant so the tenant connection is always usable.
 */
class ResolveTenant
{
    public function __construct(protected TenantDatabase $database) {}

    public function handle(Request $request, Closure $next): Response
    {
        $principal = $this->resolvePrincipal($request);
        app()->instance('active_principal', $principal);

        $tenant = $this->resolveTenant($request, $principal);

        if ($tenant !== null) {
            $this->database->configure($tenant);
            app()->instance('active_tenant', $tenant);
            $request->session()->put('active_principal_id', $tenant->principal_id);
        } else {
            app()->instance('active_tenant', null);
            $this->database->fallbackToCentral();
        }

        return $next($request);
    }

    protected function resolvePrincipal(Request $request): ?Principal
    {
        try {
            $user = $request->user();

            if ($user === null) {
                return null;
            }

            // A user bound to a tenant inherits that tenant's principal.
            if ($user->getAttribute('tenant_id')) {
                return Tenant::query()->find($user->getAttribute('tenant_id'))?->principal;
            }

            $sessionId = $request->session()->get('active_principal_id');

            if ($sessionId) {
                $principal = Principal::query()->find($sessionId);

                if ($principal !== null) {
                    return $principal;
                }
            }

            // Fall back to the user's own principal, otherwise the first
            // principal so central users always have a working connection.
            return $user->principal ?? Principal::query()->orderBy('id')->first();
        } catch (Throwable) {
            return null;
        }
    }

    protected function resolveTenant(Request $request, ?Principal $principal): ?Tenant
    {
        try {
            $user = $request->user();

            if ($user === null) {
                return null;
            }

            // A user bound to a specific tenant always stays there.
            if ($boundId = $user->getAttribute('tenant_id')) {
                return Tenant::query()->find($boundId);
            }

            $sessionId = $request->session()->get('active_tenant_id');

            if ($sessionId) {
                $tenant = Tenant::query()->find($sessionId);

                // Honour the session only when the tenant belongs to the
                // active principal.
                if ($tenant !== null && ($principal === null || $tenant->principal_id === $principal->getKey())) {
                    return $tenant;
                }
            }

            return $principal?->tenants()->orderBy('id')->first();
        } catch (Throwable) {
            return null;
        }
    }
}
