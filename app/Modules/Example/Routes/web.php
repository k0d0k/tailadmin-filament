<?php

use App\Modules\Example\Http\Controllers\ExampleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'tenant'])
    ->prefix('panel/examples')
    ->name('panel.examples.')
    ->group(function (): void {
        Route::get('/', ExampleController::class)
            ->middleware('can:view_any_user')
            ->name('index');
    });
