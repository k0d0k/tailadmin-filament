<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

/**
 * Discovers legacy modules in /Modules and first-party modules in app/Modules.
 *
 * Legacy modules keep the Modules\\ namespace. New modules use App\\Modules\\,
 * which is already covered by Laravel's default App\\ => app/ PSR-4 mapping.
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ($this->providers() as $provider) {
            $this->app->register($provider);
        }
    }

    public function boot(): void
    {
        foreach ($this->basePaths() as $module) {
            // Modules with a provider own their route, migration and view loading.
            if (! $this->hasProvider($module['path'])) {
                $routes = $module['path'].'/Routes/web.php';
                if (File::exists($routes)) {
                    $this->loadRoutesFrom($routes);
                }

                $migrations = $module['path'].'/Database/Migrations';
                if (File::isDirectory($migrations)) {
                    $this->loadMigrationsFrom($migrations);
                }
            }

            $views = $module['path'].'/Resources/views';
            if (File::isDirectory($views)) {
                $this->loadViewsFrom($views, 'module-'.strtolower(basename($module['path'])));
            }
        }
    }

    /** @return array<int, array{path:string, namespace:string}> */
    protected function moduleRoots(): array
    {
        return [
            [
                'path' => (string) config('modules.path', base_path('Modules')),
                'namespace' => 'Modules\\',
            ],
            [
                'path' => app_path('Modules'),
                'namespace' => 'App\\Modules\\',
            ],
        ];
    }

    /** @return array<int, array{path:string, namespace:string}> */
    protected function basePaths(): array
    {
        $modules = [];

        foreach ($this->moduleRoots() as $root) {
            if (! File::isDirectory($root['path'])) {
                continue;
            }

            foreach (File::directories($root['path']) as $path) {
                if (File::isDirectory($path.'/Providers') || File::isDirectory($path.'/Routes')) {
                    $modules[] = ['path' => $path, 'namespace' => $root['namespace']];
                }
            }
        }

        return $modules;
    }

    /** @return array<int, class-string> */
    protected function providers(): array
    {
        $providers = [];

        foreach ($this->moduleRoots() as $root) {
            if (! File::isDirectory($root['path'])) {
                continue;
            }

            foreach (File::glob($root['path'].'/*/Providers/*ServiceProvider.php') ?: [] as $file) {
                $relative = str_replace([$root['path'].'/', '.php'], '', $file);
                $class = $root['namespace'].str_replace('/', '\\', $relative);

                if (class_exists($class)) {
                    $providers[] = $class;
                }
            }
        }

        return array_values(array_unique($providers));
    }

    protected function hasProvider(string $path): bool
    {
        return (bool) (File::glob($path.'/Providers/*ServiceProvider.php') ?: []);
    }
}
