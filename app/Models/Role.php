<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use Auditable, HasSlug;

    public const SCOPE_CENTRAL = 'central';
    public const SCOPE_TENANT = 'tenant';

    public const UNIT_SCOPE_ALL = 'all';
    public const UNIT_SCOPE_OWN = 'own';
    public const UNIT_SCOPE_SELF = 'self';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'guard_name',
        'label',
        'scope',
        'unit_scope',
        'description',
        'slug',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => 'string',
            'unit_scope' => 'string',
        ];
    }

    /**
     * Roles are addressed by their slug in panel URLs, e.g. panel/roles/operator/edit.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Menus this role has access to, with the granted abilities on the pivot.
     */
    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'role_menu')
            ->withPivot(['can_view', 'can_create', 'can_update', 'can_delete', 'can_export'])
            ->withTimestamps();
    }

    /**
     * Human readable label, falling back to a headline of the role name.
     */
    public function displayName(): string
    {
        $label = $this->getAttribute('label');

        return filled($label) ? (string) $label : \Illuminate\Support\Str::headline((string) $this->name);
    }

    /**
     * Localised scope label (Central / Unit).
     */
    public function scopeLabel(): string
    {
        return __('ui.roles.scopes.'.($this->getAttribute('scope') ?: self::SCOPE_CENTRAL));
    }

    /**
     * Localised unit visibility label (All / Own / Self).
     */
    public function unitScopeLabel(): string
    {
        return __('ui.roles.unit_scopes.'.($this->getAttribute('unit_scope') ?: self::UNIT_SCOPE_ALL));
    }

    /**
     * Scopes offered by the Role & Access screen.
     *
     * @return array<string, string>
     */
    public static function scopeOptions(): array
    {
        return [
            self::SCOPE_CENTRAL => __('ui.roles.scopes.central'),
            self::SCOPE_TENANT => __('ui.roles.scopes.tenant'),
        ];
    }

    /**
     * Unit visibility options offered by the Role & Access screen.
     *
     * @return array<string, string>
     */
    public static function unitScopeOptions(): array
    {
        return [
            self::UNIT_SCOPE_ALL => __('ui.roles.unit_scopes.all'),
            self::UNIT_SCOPE_OWN => __('ui.roles.unit_scopes.own'),
            self::UNIT_SCOPE_SELF => __('ui.roles.unit_scopes.self'),
        ];
    }
}
