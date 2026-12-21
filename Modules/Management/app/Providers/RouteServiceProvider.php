<?php

namespace Modules\Management\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected $namespace = 'Modules\Management\Http\Controllers';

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
            Route::prefix(config('core.admin-prefix'))
                ->middleware(['backend'])
                ->namespace($this->namespace.'\Backend')
                ->group(__DIR__.'/../../routes/backend.php');
        });

        if (config('core.translation_front')) {
            $front = Route::prefix('{locale}')->middleware(['web', 'locale']);
        } else {
            $front = Route::middleware(['web']);
        }

        $front->group(function () {
            Route::namespace($this->namespace)
                ->group(__DIR__.'/../../routes/front.php');
        });
    }
}
