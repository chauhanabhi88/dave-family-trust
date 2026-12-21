<?php

namespace Modules\Donation\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Donation\Console\CheckPaymentDetails;
use Modules\Donation\Console\PendingDigest;
use Modules\Donation\Listeners\CheckPaymentDetailsOnSettingsSave;
use Modules\Donation\Models\Donation;
use Modules\Donation\Models\DonorStory;
use Modules\Donation\Repositories\Cache\CacheDonationDecorator;
use Modules\Donation\Repositories\Cache\CacheDonorStoryDecorator;
use Modules\Donation\Repositories\DonationRepository;
use Modules\Donation\Repositories\DonorStoryRepository;
use Modules\Donation\Repositories\Eloquent\EloquentDonationRepository;
use Modules\Donation\Repositories\Eloquent\EloquentDonorStoryRepository;
use Modules\Settings\Events\SettingsSaved;

class DonationServiceProvider extends ServiceProvider
{
    protected $defer = false;

    public function boot(): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->registerBindings();

        Event::listen(SettingsSaved::class, CheckPaymentDetailsOnSettingsSave::class);
        $this->commands([CheckPaymentDetails::class, PendingDigest::class]);
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerConfig(): void
    {
        $this->publishes([__DIR__.'/../../config/config.php' => config_path('modules/donation.php')], 'config');
        $this->mergeConfigFrom(__DIR__.'/../../config/config.php', 'donation');
    }

    protected function registerViews(): void
    {
        $sourcePath = __DIR__.'/../../resources/views';

        $this->publishes([$sourcePath => resource_path('views/modules/donation')], 'views');
        $this->loadViewsFrom([$sourcePath], 'donation');
    }

    protected function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/donation');

        $this->loadTranslationsFrom(is_dir($langPath) ? $langPath : __DIR__.'/../../resources/lang', 'donation');
    }

    /**
     * Each repository is bound to its Eloquent class, wrapped in the cache decorator only when
     * the module's `cache` flag is on.
     */
    protected function registerBindings(): void
    {
        $bindings = [
            DonationRepository::class => [EloquentDonationRepository::class, Donation::class, CacheDonationDecorator::class],
            DonorStoryRepository::class => [EloquentDonorStoryRepository::class, DonorStory::class, CacheDonorStoryDecorator::class],
        ];

        foreach ($bindings as $interface => [$eloquent, $model, $decorator]) {
            $this->app->bind($interface, function () use ($eloquent, $model, $decorator) {
                $repository = new $eloquent(new $model);

                return getModule('donation', 'cache') ? new $decorator($repository) : $repository;
            });
        }
    }

    public function provides(): array
    {
        return [];
    }
}
