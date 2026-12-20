<?php

namespace Modules\Website\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected $namespace = 'Modules\Website\Http\Controllers';

    public function boot()
    {
        parent::boot();
    }

    public function map()
    {
        if (config('core.translation')) {
            $backend = Route::prefix('{locale}')->middleware(['web', 'locale']);
        } else {
            $backend = Route::middleware(['web']);
        }

        $backend->group(function () {
            $this->mapBackendRoutes();
        });

        if (config('core.translation_front')) {
            $front = Route::prefix('{locale}')->middleware(['web', 'locale']);
        } else {
            $front = Route::middleware(['web']);
        }

        $front->group(function () {
            $this->mapFrontRoutes();
        });
    }

    protected function mapBackendRoutes(): void
    {
        Route::prefix(config('core.admin-prefix'))
            ->middleware(['backend'])
            ->namespace($this->namespace.'\Backend')
            ->group(__DIR__.'/../../routes/backend.php');
    }

    protected function mapFrontRoutes(): void
    {
        Route::namespace($this->namespace)
            ->group(__DIR__.'/../../routes/front.php');
    }
}
