<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Panel\MenuAccess;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Panel authorization follows the role ↔ menu access matrix: central
        // roles (super admin & operator) pass every check, while other roles
        // are granted the abilities ticked on their `/panel/roles/{id}/access`
        // screen. Returning null keeps the regular policies in charge.
        Gate::before(fn (?User $user, string $ability, array $arguments = []): ?bool => MenuAccess::gate($user, $ability, $arguments));
    }
}
