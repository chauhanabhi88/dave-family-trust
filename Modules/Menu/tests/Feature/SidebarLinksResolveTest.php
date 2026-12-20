<?php

use Illuminate\Support\Facades\Route;
use Modules\Menu\Database\Seeders\MenuTableSeeder;
use Modules\Menu\Models\Menu;

it('uses Member wording and the reserved-name-free group label in the fresh-install sidebar', function () {
    (new MenuTableSeeder)->run();

    $groupId = Menu::where('link', 'admin.customer.index')->value('parent_id');

    expect(Menu::pluck('label')->implode('|'))->not->toMatch('/customer/i')
        ->and(Menu::find($groupId)->label)->toBe('Member Accounts');
});

it('only lists sidebar links whose routes exist, apart from the known disabled-Blog rows', function () {
    (new MenuTableSeeder)->run();

    $unresolved = Menu::where('status', config('core.enabled'))
        ->whereNotNull('link')->where('link', '!=', '')
        ->pluck('link')
        ->reject(fn (string $link) => str_starts_with($link, 'http') || Route::has($link))
        ->values()->all();

    // Blog is disabled; its rows are hidden by the Phase 8 sidebar seeder. Anything else is a new break.
    expect(array_filter($unresolved, fn (string $link) => ! str_starts_with($link, 'admin.blog')))->toBe([]);
});

it('keeps ImportReport disabled with no sidebar rows pointing at it', function () {
    (new MenuTableSeeder)->run();

    expect(Module::isDisabled('ImportReport'))->toBeTrue()
        ->and(Route::has('admin.importreport.index'))->toBeFalse()
        ->and(Menu::where('link', 'like', 'admin.importreport%')->count())->toBe(0);
});

it('shows the admin dashboard with the Member Accounts group in the sidebar', function () {
    (new MenuTableSeeder)->run();
    actingAsAdmin();

    $this->get(route('admin.dashboard.index', updateUrlParams()))
        ->assertOk()
        ->assertSee('Member Accounts')
        ->assertSee('Member List');
});
