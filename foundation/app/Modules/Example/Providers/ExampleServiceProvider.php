<?php

namespace App\Modules\Example\Providers;

use Illuminate\Support\ServiceProvider;

class ExampleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $modulePath = dirname(__DIR__);

        $this->loadRoutesFrom($modulePath.'/Routes/web.php');
        $this->loadViewsFrom($modulePath.'/Resources/views', 'example');
        $this->loadMigrationsFrom($modulePath.'/Database/Migrations');
    }
}
