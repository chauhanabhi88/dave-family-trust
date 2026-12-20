<?php

namespace Modules\Theme\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Theme\Models\Theme;
use Modules\Theme\Repositories\Cache\CacheThemeDecorator;
use Modules\Theme\Repositories\Eloquent\EloquentThemeRepository;

class ThemeServiceProvider extends ServiceProvider
{
    /**
     * Indicates if loading of the provider is deferred.
     *
     * @var bool
     */
    protected $defer = false;

    /**
     * Boot the application events.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->registerBindings();
        $this->registerFrontendComponents();
        $this->registerStyleguide();
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
    }

    /**
     * Register config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->publishes([
            __DIR__.'/../../config/config.php' => config_path('modules/theme.php'),
        ], 'config');
        $this->mergeConfigFrom(
            __DIR__.'/../../config/config.php', 'theme'
        );
    }

    /**
     * Register views.
     *
     * @return void
     */
    public function registerViews()
    {
        $viewPath = resource_path('views/modules/theme');

        $sourcePath = __DIR__.'/../../resources/views';

        $this->publishes([
            $sourcePath => $viewPath,
        ], 'views');

        $this->loadViewsFrom(array_map(function ($path) {
            return $path;
        }, [$sourcePath]), 'theme');
    }

    /**
     * Register translations.
     *
     * @return void
     */
    public function registerTranslations()
    {
        $langPath = resource_path('lang/modules/theme');

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, 'theme');
        } else {
            $this->loadTranslationsFrom(__DIR__.'/../../resources/lang', 'theme');
        }
    }

    /**
     * Anonymous Blade components used as <x-theme::frontend.page-header> and so on.
     */
    protected function registerFrontendComponents(): void
    {
        Blade::anonymousComponentPath(__DIR__.'/../../resources/views/components', 'theme');
    }

    /**
     * A page that shows every frontend component. Local development only.
     */
    protected function registerStyleguide(): void
    {
        if (! $this->app->isLocal() || $this->app->routesAreCached()) {
            return;
        }

        Route::middleware('web')->get('/_styleguide', fn () => view('theme::frontend.styleguide'))->name('theme.styleguide');
    }

    private function registerBindings()
    {
        $this->app->bind(
            'Modules\Theme\Repositories\ThemeRepository',
            function () {
                $repository = new EloquentThemeRepository(new Theme);

                if (! getModule('theme', 'cache')) {
                    return $repository;
                }

                return new CacheThemeDecorator($repository);
            }
        );
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return [];
    }
}
