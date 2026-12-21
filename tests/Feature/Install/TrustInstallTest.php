<?php

use Database\Seeders\TrustInstallSeeder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Modules\Customer\Models\Customer;
use Modules\Mail\Models\MailTemplate;
use Modules\Role\Models\Role;
use Modules\User\Models\User;

/**
 * Every backend screen that opens without an id.
 *
 * @return array<string, string> route name => URL
 */
function backendScreens(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route) => in_array('GET', $route->methods(), true)
            && str_starts_with($route->uri(), trim(config('core.admin-prefix'), '/').'/')
            && ! str_contains($route->uri(), '{')
            && collect($route->middleware())->contains(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'can:')))
        ->mapWithKeys(fn (RoutingRoute $route) => [$route->getName() => url($route->uri())])
        ->all();
}

function installedRowCounts(): array
{
    return collect(['settings', 'role', (new User)->getTable(), 'menu', 'columns', 'language', 'mail_templates', 'pages', 'cron', 'attribute', 'directory_country', 'banner_group', 'committee'])
        ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
        ->all();
}

beforeEach(function () {
    $this->seed(TrustInstallSeeder::class);
});

it('sets up a new installation', function () {
    $master = Role::where('slug', 'master_admin')->firstOrFail();
    $permissions = json_decode($master->permissions, true);
    $asked = collect(Route::getRoutes()->getRoutes())->flatMap->middleware()
        ->filter(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'can:'))
        ->map(fn (string $middleware) => substr($middleware, 4))->unique();

    expect($asked->diff($permissions)->values()->all())->toBe([])
        ->and(settings('core', 'timezone'))->toBe('Asia/Kolkata')
        ->and(settings('mail', 'sender_email'))->toBe(config('mail.from.address'))
        ->and(DB::table('language')->where('locale', 'en')->exists())->toBeTrue()
        ->and(Customer::count())->toBe(0)
        ->and(User::count())->toBe(1)
        ->and(User::first()->role_id)->toBe($master->id)
        // Outside a developer's machine the stock account is not created.
        ->and(User::first()->email)->toBe(config('user.install_admin_email'));
});

it('gives every sidebar list its grid columns', function () {
    $links = DB::table('menu')->whereIn('link', array_keys(require base_path('Modules/Column/database/data/base_columns.php')))->pluck('id', 'link');

    expect($links)->not->toBeEmpty();
    foreach ($links as $link => $menuId) {
        expect(DB::table('columns')->where('menu_id', $menuId)->exists())->toBeTrue("no columns for {$link}");
    }
});

it('can be run again without changing what is there', function () {
    MailTemplate::first()->update(['subject' => 'Edited by the Trust']);
    setModuleSettings('core', ['timezone' => 'UTC']);
    $before = installedRowCounts();

    $this->seed(TrustInstallSeeder::class);

    expect(installedRowCounts())->toBe($before)
        ->and(MailTemplate::first()->subject)->toBe('Edited by the Trust')
        ->and(settings('core', 'timezone'))->toBe('UTC');
});

it('keeps edited mail templates when the Mail module is seeded again', function () {
    MailTemplate::first()->update(['subject' => 'Edited by the Trust']);

    $this->artisan('module:seed', ['module' => ['Mail'], '--force' => true])->assertSuccessful();

    expect(MailTemplate::first()->subject)->toBe('Edited by the Trust');
});

it('opens every admin screen for the installed master admin', function () {
    $this->actingAs(User::firstOrFail());

    $broken = [];
    foreach (backendScreens() as $name => $url) {
        $status = $this->get($url)->getStatusCode();
        if (! in_array($status, [200, 302], true)) {
            $broken[$name] = $status;
        }
    }

    expect($broken)->toBe([]);
});

it('never fails with a server error on any admin screen for the Trust roles', function (string $slug) {
    $this->actingAs(User::factory()->create(['role_id' => Role::where('slug', $slug)->firstOrFail()->id]));

    $broken = [];
    foreach (backendScreens() as $name => $url) {
        $status = $this->get($url)->getStatusCode();
        if ($status >= 500) {
            $broken[$name] = $status;
        }
    }

    expect($broken)->toBe([]);
})->with(['admin', 'committee_editor']);
