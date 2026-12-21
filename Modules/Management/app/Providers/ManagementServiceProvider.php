<?php

namespace Modules\Management\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Management\Models\Committee;
use Modules\Management\Models\CommitteeMember;
use Modules\Management\Models\PastChairman;
use Modules\Management\Models\Trustee;
use Modules\Management\Repositories\Cache\CacheCommitteeDecorator;
use Modules\Management\Repositories\Cache\CacheCommitteeMemberDecorator;
use Modules\Management\Repositories\Cache\CachePastChairmanDecorator;
use Modules\Management\Repositories\Cache\CacheTrusteeDecorator;
use Modules\Management\Repositories\CommitteeMemberRepository;
use Modules\Management\Repositories\CommitteeRepository;
use Modules\Management\Repositories\Eloquent\EloquentCommitteeMemberRepository;
use Modules\Management\Repositories\Eloquent\EloquentCommitteeRepository;
use Modules\Management\Repositories\Eloquent\EloquentPastChairmanRepository;
use Modules\Management\Repositories\Eloquent\EloquentTrusteeRepository;
use Modules\Management\Repositories\PastChairmanRepository;
use Modules\Management\Repositories\TrusteeRepository;

class ManagementServiceProvider extends ServiceProvider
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
        $this->publishes([__DIR__.'/../../config/config.php' => config_path('modules/management.php')], 'config');
        $this->mergeConfigFrom(__DIR__.'/../../config/config.php', 'management');
    }

    protected function registerViews(): void
    {
        $sourcePath = __DIR__.'/../../resources/views';

        $this->publishes([$sourcePath => resource_path('views/modules/management')], 'views');
        $this->loadViewsFrom([$sourcePath], 'management');
    }

    protected function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/management');

        $this->loadTranslationsFrom(is_dir($langPath) ? $langPath : __DIR__.'/../../resources/lang', 'management');
    }

    /**
     * Each repository is bound to its Eloquent class, wrapped in the cache decorator only when
     * the module's `cache` flag is on.
     */
    protected function registerBindings(): void
    {
        $bindings = [
            PastChairmanRepository::class => [EloquentPastChairmanRepository::class, PastChairman::class, CachePastChairmanDecorator::class],
            TrusteeRepository::class => [EloquentTrusteeRepository::class, Trustee::class, CacheTrusteeDecorator::class],
            CommitteeRepository::class => [EloquentCommitteeRepository::class, Committee::class, CacheCommitteeDecorator::class],
            CommitteeMemberRepository::class => [EloquentCommitteeMemberRepository::class, CommitteeMember::class, CacheCommitteeMemberDecorator::class],
        ];

        foreach ($bindings as $interface => [$eloquent, $model, $decorator]) {
            $this->app->bind($interface, function () use ($eloquent, $model, $decorator) {
                $repository = new $eloquent(new $model);

                return getModule('management', 'cache') ? new $decorator($repository) : $repository;
            });
        }
    }

    public function provides(): array
    {
        return [];
    }
}
