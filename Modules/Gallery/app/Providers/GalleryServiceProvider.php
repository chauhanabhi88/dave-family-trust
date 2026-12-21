<?php

namespace Modules\Gallery\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Models\GalleryPhoto;
use Modules\Gallery\Repositories\Cache\CacheGalleryAlbumDecorator;
use Modules\Gallery\Repositories\Cache\CacheGalleryPhotoDecorator;
use Modules\Gallery\Repositories\Eloquent\EloquentGalleryAlbumRepository;
use Modules\Gallery\Repositories\Eloquent\EloquentGalleryPhotoRepository;
use Modules\Gallery\Repositories\GalleryAlbumRepository;
use Modules\Gallery\Repositories\GalleryPhotoRepository;

class GalleryServiceProvider extends ServiceProvider
{
    protected $defer = false;

    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->registerBindings();
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerConfig(): void
    {
        $this->publishes([__DIR__.'/../../config/config.php' => config_path('modules/gallery.php')], 'config');
        $this->mergeConfigFrom(__DIR__.'/../../config/config.php', 'gallery');
    }

    protected function registerViews(): void
    {
        $sourcePath = __DIR__.'/../../resources/views';

        $this->publishes([$sourcePath => resource_path('views/modules/gallery')], 'views');
        $this->loadViewsFrom([$sourcePath], 'gallery');
    }

    protected function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/gallery');

        $this->loadTranslationsFrom(is_dir($langPath) ? $langPath : __DIR__.'/../../resources/lang', 'gallery');
    }

    /**
     * Each repository is bound to its Eloquent class, wrapped in the cache decorator only when
     * the module's `cache` flag is on.
     */
    protected function registerBindings(): void
    {
        $bindings = [
            GalleryAlbumRepository::class => [EloquentGalleryAlbumRepository::class, GalleryAlbum::class, CacheGalleryAlbumDecorator::class],
            GalleryPhotoRepository::class => [EloquentGalleryPhotoRepository::class, GalleryPhoto::class, CacheGalleryPhotoDecorator::class],
        ];

        foreach ($bindings as $interface => [$eloquent, $model, $decorator]) {
            $this->app->bind($interface, function () use ($eloquent, $model, $decorator) {
                $repository = new $eloquent(new $model);

                return getModule('gallery', 'cache') ? new $decorator($repository) : $repository;
            });
        }
    }

    public function provides(): array
    {
        return [];
    }
}
