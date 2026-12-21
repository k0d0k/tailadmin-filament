<?php

namespace App\Support\Panel;

use App\Models\Menu;
use App\Models\RoleMenu;
use App\Models\User;
use App\Support\Roles;

/**
 * Bridges panel authorization with the role ↔ menu access matrix (`role_menu`).
 * Central roles (super admin & operator) are always allowed; every other role
 * is allowed when the menu mapped to a resource grants the requested ability.
 */
class MenuAccess
{
    /**
     * Panel gate abilities mapped to the ability column of the pivot table.
     *
     * @var array<string, string>
     */
    private const ABILITIES = [
        'viewAny' => 'can_view',
        'view' => 'can_view',
        'create' => 'can_create',
        'update' => 'can_update',
        'delete' => 'can_delete',
        'deleteAny' => 'can_delete',
        'forceDelete' => 'can_delete',
        'forceDeleteAny' => 'can_delete',
        'export' => 'can_export',
    ];

    /**
     * Whether the user holds one of the central (super admin / operator) roles.
     */
    public static function isCentral(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->roles->pluck('name')->intersect(Roles::central())->isNotEmpty();
    }

    /**
     * Whether the user may perform the ability on the given panel resource key
     * (the registry key, e.g. `kelas`, `users`).
     */
    public static function allows(?User $user, string $resourceKey, string $ability): bool
    {
        if ($user === null) {
            return false;
        }

        return self::isCentral($user) || self::granted($user, $resourceKey, $ability);
    }

    /**
     * Gate hook: returns true when the matrix grants the ability (or the user
     * is a central role) and null otherwise, so the regular policies still
     * apply for every other case.
     *
     * @param  array<int, mixed>  $arguments
     */
    public static function gate(?User $user, string $ability, array $arguments = []): ?bool
    {
        if ($user === null) {
            return null;
        }

        if (self::isCentral($user)) {
            return true;
        }

        $key = self::resourceKey($arguments[0] ?? null);

        if ($key === null) {
            return null;
        }

        return self::granted($user, $key, $ability) ?: null;
    }

    /**
     * Whether a role of the user has been granted the ability on any menu that
     * points at the given resource.
     */
    protected static function granted(?User $user, string $resourceKey, string $ability): bool
    {
        $column = self::ABILITIES[$ability] ?? null;

        if ($user === null || $column === null) {
            return false;
        }

        $menuIds = Menu::query()->where('resource', $resourceKey)->pluck('id');

        if ($menuIds->isEmpty()) {
            return false;
        }

        return RoleMenu::query()
            ->whereIn('role_id', $user->roles->pluck('id'))
            ->whereIn('menu_id', $menuIds)
            ->where($column, true)
            ->exists();
    }

    /**
     * Panel resource key for a model class or instance, when it is registered.
     */
    protected static function resourceKey(mixed $model): ?string
    {
        $class = is_object($model) ? $model::class : (is_string($model) ? $model : null);

        if ($class === null || ! class_exists($class)) {
            return null;
        }

        static $map = null;

        if ($map === null) {
            $map = [];

            foreach (ResourceRegistry::all() as $key => $definition) {
                if (isset($definition['model'])) {
                    $map[ltrim((string) $definition['model'], '\\')] = $key;
                }
            }
        }

        return $map[ltrim($class, '\\')] ?? null;
    }
}
