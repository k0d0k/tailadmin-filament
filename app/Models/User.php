<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasSlug;
use App\Support\Acl;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasFactory, HasRoles, HasSlug, Notifiable;

    protected $fillable = [
        'slug', 'principal_id', 'tenant_id', 'name', 'email', 'password',
        'skin', 'mode', 'font', 'font_size', 'sidebar', 'content_width',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function principal(): BelongsTo
    {
        return $this->belongsTo(Principal::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Resolve the user's appearance preferences, falling back to the panel
     * defaults for anything the user has not customised yet.
     *
     * @return array<string, string>
     */
    public function appearance(): array
    {
        return [
            'skin' => $this->getAttribute('skin') ?: config('panel.default_skin', 'indigo'),
            'mode' => $this->getAttribute('mode') ?: config('panel.default_mode', 'system'),
            'font' => $this->getAttribute('font') ?: config('panel.default_font', 'inter'),
            'font_size' => $this->getAttribute('font_size') ?: config('panel.default_font_size', 'lg'),
            'sidebar' => $this->getAttribute('sidebar') ?: config('panel.default_sidebar', 'expanded'),
            'content_width' => $this->getAttribute('content_width') ?: config('panel.default_content_width', 'fluid'),
        ];
    }

    /**
     * Whether the account operates at the principal (central) level. Such users
     * are not bound to a single tenant and may pick the active principal and
     * tenant from the topbar switcher.
     */
    public function isPrincipal(): bool
    {
        return $this->getAttribute('tenant_id') === null;
    }

    /**
     * Only users with explicit permissions may enter Filament.
     * The super-admin role remains the explicit administrative bypass.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasRole(Acl::SUPER_ADMIN_ROLE)
            || $this->getAllPermissions()->isNotEmpty();
    }
}
