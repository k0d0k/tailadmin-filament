<?php

namespace App\Support\Panel;

use App\Models\Menu;
use App\Models\RoleMenu;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Builds the TailAdmin sidebar sections from the database driven `menus`
 * table. Visibility follows the per-role access matrix (`role_menu`): central
 * roles (super admin & operator) see every menu, every other role only sees
 * the menus it has been granted the `can_view` ability on.
 */
class PanelMenu
{
    /**
     * Menu sections keyed by group label. A group of `''` means a standalone
     * entry that is rendered without a heading.
     *
     * @return array<string, array<int, array{title: string, icon: string, url: string, active: bool}>>
     */
    public static function sections(?User $user): array
    {
        if (! Schema::hasTable('menus')) {
            return [];
        }

        try {
            $roots = Menu::query()
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->where('is_visible', true)
                ->orderBy('sort')
                ->orderBy('label')
                ->with(['children' => fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_visible', true)
                    ->orderBy('sort')
                    ->orderBy('label')])
                ->get();
        } catch (Throwable) {
            return [];
        }

        $isCentral = self::isCentral($user);
        $granted = $isCentral ? [] : self::grantedMenuIds($user);

        $sections = [];

        foreach ($roots as $root) {
            $items = [];

            foreach ($root->children as $child) {
                $item = self::item($child, $isCentral, $granted);

                if ($item !== null) {
                    $items[] = $item;
                }
            }

            if ($items !== []) {
                $sections[$root->label()] = $items;

                continue;
            }

            // A root without visible children can still be a direct link.
            $item = self::item($root, $isCentral, $granted);

            if ($item !== null) {
                $sections[''][] = $item;
            }
        }

        return $sections;
    }

    /**
     * Map a menu into a sidebar item, or null when it is hidden / unresolvable.
     *
     * @param  array<int, true>  $granted
     * @return array{title: string, icon: string, url: string, active: bool}|null
     */
    protected static function item(Menu $menu, bool $isCentral, array $granted): ?array
    {
        if (! self::visible($menu, $isCentral, $granted)) {
            return null;
        }

        $url = $menu->panelUrl();

        if ($url === null) {
            return null;
        }

        return [
            'title' => $menu->label(),
            'icon' => $menu->icon ?: 'bars-3',
            'url' => $url,
            'active' => self::isActive($url),
        ];
    }

    /**
     * A menu is visible to a central role (super admin / operator) or to a user
     * whose role has been granted the `can_view` ability on it.
     *
     * @param  array<int, true>  $granted
     */
    protected static function visible(Menu $menu, bool $isCentral, array $granted): bool
    {
        if ($isCentral) {
            return true;
        }

        return isset($granted[(int) $menu->getKey()]);
    }

    /**
     * Whether the user holds one of the central (super admin / operator) roles.
     */
    protected static function isCentral(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->roles->pluck('name')->intersect(Roles::central())->isNotEmpty();
    }

    /**
     * Menu ids the user has been granted the `can_view` ability on, keyed by id
     * so lookups stay O(1).
     *
     * @return array<int, true>
     */
    protected static function grantedMenuIds(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $roleIds = $user->roles->pluck('id')->all();

        if ($roleIds === []) {
            return [];
        }

        return RoleMenu::query()
            ->whereIn('role_id', $roleIds)
            ->where('can_view', true)
            ->pluck('menu_id')
            ->mapWithKeys(fn ($id): array => [(int) $id => true])
            ->all();
    }

    /**
     * Whether the current request points at the given menu url.
     */
    protected static function isActive(?string $url): bool
    {
        if (blank($url)) {
            return false;
        }

        return rtrim(request()->url(), '/') === rtrim($url, '/');
    }
}
