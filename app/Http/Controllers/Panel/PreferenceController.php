<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Principal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Persists the active principal (mitra) and tenant (cabang) picked from the
 * panel topbar switcher, mirroring the k0d0k/cmslba preference endpoints.
 */
class PreferenceController extends Controller
{
    public function switchPrincipal(Request $request): RedirectResponse
    {
        $principal = Principal::query()->findOrFail($request->integer('principal_id'));

        $request->session()->put('active_principal_id', $principal->getKey());
        // Tenants belong to a principal, so reset the active tenant on switch.
        $request->session()->forget('active_tenant_id');

        return back();
    }

    public function switchTenant(Request $request): RedirectResponse
    {
        $tenantId = $request->input('tenant_id');

        if ($tenantId) {
            $request->session()->put('active_tenant_id', (int) $tenantId);
        } else {
            $request->session()->forget('active_tenant_id');
        }

        return back();
    }
}
