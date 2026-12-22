<?php

namespace Modules\Website\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Management\Models\Committee;
use Modules\Pages\Models\Pages;
use Modules\Website\Console\GoLiveCheck;
use Modules\Website\Console\PruneVisitors;
use Modules\Website\Http\Middleware\SecurityHeaders;
use Modules\Website\Http\Middleware\TrackVisitor;
use Modules\Website\Models\Advertisement;
use Modules\Website\Models\Bulletin;
use Modules\Website\Models\ImportantDate;
use Modules\Website\Models\StudentAchievement;
use Modules\Website\Models\TravelDistance;
use Modules\Website\Observers\FlushSiteMenu;
use Modules\Website\Repositories\AdvertisementRepository;
use Modules\Website\Repositories\BulletinRepository;
use Modules\Website\Repositories\Cache\CacheAdvertisementDecorator;
use Modules\Website\Repositories\Cache\CacheBulletinDecorator;
use Modules\Website\Repositories\Cache\CacheImportantDateDecorator;
use Modules\Website\Repositories\Cache\CacheStudentAchievementDecorator;
use Modules\Website\Repositories\Cache\CacheTravelDistanceDecorator;
use Modules\Website\Repositories\Eloquent\EloquentAdvertisementRepository;
use Modules\Website\Repositories\Eloquent\EloquentBulletinRepository;
use Modules\Website\Repositories\Eloquent\EloquentImportantDateRepository;
use Modules\Website\Repositories\Eloquent\EloquentStudentAchievementRepository;
use Modules\Website\Repositories\Eloquent\EloquentTravelDistanceRepository;
use Modules\Website\Repositories\ImportantDateRepository;
use Modules\Website\Repositories\StudentAchievementRepository;
use Modules\Website\Repositories\TravelDistanceRepository;
use Modules\Website\Support\ModuleCheck;
use Modules\Website\View\Composers\HomeComposer;
use Modules\Website\View\Composers\SiteLayoutComposer;

class WebsiteServiceProvider extends ServiceProvider
{
    protected $defer = false;

    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->registerBindings();
        $this->registerComposers();
        $this->registerObservers();
        $this->registerMiddleware();
        $this->registerRateLimiters();
        $this->registerCommands();
        $this->forceHttpsInProduction();
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerConfig(): void
    {
        $this->publishes([__DIR__.'/../../config/config.php' => config_path('modules/website.php')], 'config');
        $this->mergeConfigFrom(__DIR__.'/../../config/config.php', 'website');
    }

    protected function registerViews(): void
    {
        $sourcePath = __DIR__.'/../../resources/views';

        $this->publishes([$sourcePath => resource_path('views/modules/website')], 'views');
        $this->loadViewsFrom([$sourcePath], 'website');
    }

    protected function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/website');

        $this->loadTranslationsFrom(is_dir($langPath) ? $langPath : __DIR__.'/../../resources/lang', 'website');
    }

    /**
     * Each repository is bound to its Eloquent class, wrapped in the cache decorator only when
     * the module's `cache` flag is on.
     */
    protected function registerBindings(): void
    {
        $bindings = [
            ImportantDateRepository::class => [EloquentImportantDateRepository::class, ImportantDate::class, CacheImportantDateDecorator::class],
            BulletinRepository::class => [EloquentBulletinRepository::class, Bulletin::class, CacheBulletinDecorator::class],
            TravelDistanceRepository::class => [EloquentTravelDistanceRepository::class, TravelDistance::class, CacheTravelDistanceDecorator::class],
            AdvertisementRepository::class => [EloquentAdvertisementRepository::class, Advertisement::class, CacheAdvertisementDecorator::class],
            StudentAchievementRepository::class => [EloquentStudentAchievementRepository::class, StudentAchievement::class, CacheStudentAchievementDecorator::class],
        ];

        foreach ($bindings as $interface => [$eloquent, $model, $decorator]) {
            $this->app->bind($interface, function () use ($eloquent, $model, $decorator) {
                $repository = new $eloquent(new $model);

                return getModule('website', 'cache') ? new $decorator($repository) : $repository;
            });
        }
    }

    protected function registerComposers(): void
    {
        View::composer('theme::layouts.frontend.app', SiteLayoutComposer::class);
        View::composer('pages::frontend.home', HomeComposer::class);
    }

    /**
     * Anything that feeds the public menu clears its cache when it changes.
     */
    protected function registerObservers(): void
    {
        $models = [Pages::class, Bulletin::class];

        if (ModuleCheck::enabled('Management') && class_exists(Committee::class)) {
            $models[] = Committee::class;
        }

        foreach ($models as $model) {
            $model::observe(FlushSiteMenu::class);
        }
    }

    protected function registerMiddleware(): void
    {
        $kernel = $this->app->make(HttpKernel::class);
        $kernel->appendMiddlewareToGroup('web', TrackVisitor::class);
        $kernel->appendMiddlewareToGroup('web', SecurityHeaders::class);
    }

    /**
     * Every generated link, redirect and emailed URL is https on the live site (04 §1).
     * `public/.htaccess` redirects plain http requests.
     */
    protected function forceHttpsInProduction(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }

    protected function registerRateLimiters(): void
    {
        RateLimiter::for('front-forms', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('donation', fn (Request $request) => Limit::perMinutes(10, 5)->by($request->ip()));
    }

    protected function registerCommands(): void
    {
        $this->commands([GoLiveCheck::class, PruneVisitors::class]);
    }

    public function provides(): array
    {
        return [];
    }
}
