<?php

namespace Modules\LaravelPWA\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The root namespace to assume when generating URLs to actions.
     *
     * @var string
     */
    protected $namespace = 'Modules\LaravelPWA\Http\Controllers';

    /**
     * No `{locale}` prefix: the service worker only controls the whole site when it is served
     * from the root.
     *
     * @return void
     */
    public function map()
    {
        Route::namespace($this->namespace)
            ->group(__DIR__.'/../../routes/front.php');
    }
}
