<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Acl;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the RBAC baseline: one permission per action for every built-in
 * module and the application roles.
 *
 * - `super_admin` and `operator` co-administer the central database.
 * - The remaining roles are provisioned for every unit and carry a unit
 *   visibility scope (`all`, `own` or `self`).
 * - Only the full access roles (`super_admin`, `operator`, `admin_principal`
 *   and `unit_admin`) are granted every permission out of the box. Every other
 *   role starts empty and is configured from the Role & Access screen.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Resource keys handled by the built-in modules.
     *
     * @var array<int, string>
     */
    public const RESOURCES = ['user', 'role', 'permission', 'menu', 'principal', 'tenant'];

    public function run(): void
    {
        // The permission cache must be flushed before creating new permissions.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::RESOURCES as $resource) {
            foreach (Acl::permissionsFor($resource) as $permission) {
                Permission::findOrCreate($permission, 'web');
            }
        }

        // Standalone permission guarding the CRUD Generator page.
        Permission::findOrCreate('generate_crud', 'web');

        // Standalone permission guarding the menu builder page.
        Permission::findOrCreate('manage_menu', 'web');

        // Standalone permission guarding the report builder page.
        Permission::findOrCreate('manage_report', 'web');

        // Permissions guarding the read-only audit trail listing.
        foreach (['view_any_audit', 'view_audit'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Provision every role with its scope, unit visibility and label.
        $fullAccess = Roles::fullAccess();

        foreach (Roles::definitions() as $name => $meta) {
            $role = Role::findOrCreate($name, 'web');

            $role->forceFill([
                'label' => $meta['label'],
                'scope' => $meta['scope'],
                'unit_scope' => $meta['unit_scope'],
            ])->save();

            $role->syncPermissions(in_array($name, $fullAccess, true) ? Permission::all() : []);
        }

        // Plain end user fallback: no admin menu access at all.
        $user = Role::findOrCreate(Roles::USER, 'web');
        $user->forceFill([
            'label' => 'User',
            'scope' => 'tenant',
            'unit_scope' => 'self',
        ])->save();

        // Drop roles from the previous baseline that are no longer used.
        Role::query()->whereIn('name', ['tenant_admin', 'tenant', 'asrama'])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
