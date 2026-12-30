<?php

namespace Modules\Member\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Modules\Customer\Contracts\LoginGate;
use Modules\Customer\Contracts\RegistrationExtension;
use Modules\Customer\Contracts\StatusChangeGuard;
use Modules\Customer\Models\Customer;
use Modules\Member\Console\ForcePasswordChange;
use Modules\Member\Console\ImportFamilyBook;
use Modules\Member\Console\PrunePendingFiles;
use Modules\Member\Console\SetDefaultPassword;
use Modules\Member\Http\Middleware\DirectoryAccess;
use Modules\Member\Http\Middleware\EnsureApprovedMember;
use Modules\Member\Http\Middleware\EnsurePasswordChanged;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Observers\CustomerObserver;
use Modules\Member\Repositories\Eloquent\EloquentMemberChangeRequestRepository;
use Modules\Member\Repositories\Eloquent\EloquentMemberProfileRepository;
use Modules\Member\Repositories\MemberChangeRequestRepository;
use Modules\Member\Repositories\MemberProfileRepository;
use Modules\Member\Support\MemberLoginGate;
use Modules\Member\Support\MemberRegistrationExtension;
use Modules\Member\Support\MemberStatusChangeGuard;

class MemberServiceProvider extends ServiceProvider
{
    protected $defer = false;

    public function boot(Router $router): void
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->commands([PrunePendingFiles::class, ImportFamilyBook::class, SetDefaultPassword::class, ForcePasswordChange::class]);

        $router->aliasMiddleware('member.directory_access', DirectoryAccess::class);
        $router->aliasMiddleware('member.approved', EnsureApprovedMember::class);
        $router->aliasMiddleware('member.password_changed', EnsurePasswordChanged::class);

        Customer::resolveRelationUsing('memberProfile', fn (Customer $customer) => $customer->hasOne(MemberProfile::class, 'customer_id'));
        Customer::observe(CustomerObserver::class);

        config(['customer.redirect_route_after_login' => 'member.account.index']);
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
        $this->registerBindings();

        // These replace the defaults Customer registers with bindIf().
        $this->app->bind(LoginGate::class, MemberLoginGate::class);
        $this->app->bind(RegistrationExtension::class, MemberRegistrationExtension::class);
        $this->app->bind(StatusChangeGuard::class, MemberStatusChangeGuard::class);
    }

    /**
     * Member data is per person and approval sensitive, so it is read straight from the
     * database (module.json `cache` is off and there are no cache decorators).
     */
    protected function registerBindings(): void
    {
        $this->app->bind(MemberProfileRepository::class, fn () => new EloquentMemberProfileRepository(new MemberProfile));
        $this->app->bind(MemberChangeRequestRepository::class, fn () => new EloquentMemberChangeRequestRepository(new MemberChangeRequest));
    }

    protected function registerConfig(): void
    {
        $this->publishes([__DIR__.'/../../config/config.php' => config_path('modules/member.php')], 'config');
        $this->mergeConfigFrom(__DIR__.'/../../config/config.php', 'member');
    }

    protected function registerViews(): void
    {
        $sourcePath = __DIR__.'/../../resources/views';

        $this->publishes([$sourcePath => resource_path('views/modules/member')], 'views');
        $this->loadViewsFrom([$sourcePath], 'member');
    }

    protected function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/member');

        $this->loadTranslationsFrom(is_dir($langPath) ? $langPath : __DIR__.'/../../resources/lang', 'member');
    }

    public function provides(): array
    {
        return [];
    }
}
