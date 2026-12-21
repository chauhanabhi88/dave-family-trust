<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Management\Database\Seeders\ManagementDatabaseSeeder;
use Modules\Management\Models\Committee;
use Modules\Management\Models\Trustee;
use Modules\Website\Services\SiteMenu;
use Nwidart\Modules\Facades\Module;

beforeEach(function () {
    Storage::fake('public');
    Cache::flush();
});

function managementLinks(): array
{
    return collect(collect(app(SiteMenu::class)->main())->firstWhere('label', 'Management')['children'])
        ->map(fn ($child) => $child['label'] ?? '['.$child['heading'].']')
        ->all();
}

it('lists committees under Management and follows changes on the next request', function () {
    expect(managementLinks())->toBe(['Past Chairmen', 'Board of Trustees']);

    $second = Committee::factory()->create(['name' => 'Second', 'slug' => 'second', 'sort_order' => 2]);
    Committee::factory()->create(['name' => 'First', 'slug' => 'first', 'sort_order' => 1]);
    Committee::factory()->disabled()->create(['name' => 'Off']);

    expect(managementLinks())->toBe(['Past Chairmen', 'Board of Trustees', '[Committee]', 'First', 'Second']);

    $second->update(['name' => 'Renamed']);
    expect(managementLinks())->toContain('Renamed')->not->toContain('Second');

    $this->get('/management/past-chairmen')
        ->assertOk()
        ->assertSee('href="/management/committees/first"', false)
        ->assertSee('href="/management/board-of-trustees"', false);
});

it('replaces placeholder links cached before the module was installed', function () {
    Cache::forever(SiteMenu::KEY_MAIN, [['label' => 'Stale', 'url' => '#', 'routes' => []]]);

    $this->seed(ManagementDatabaseSeeder::class);

    expect(collect(app(SiteMenu::class)->main())->pluck('label'))->not->toContain('Stale')->toContain('Management');
});

it('shows at most two home trustees in sort order', function () {
    Trustee::factory()->onHome()->create(['name' => 'Home Third', 'sort_order' => 3]);
    Trustee::factory()->onHome()->create(['name' => 'Home Second', 'sort_order' => 2]);
    Trustee::factory()->onHome()->create(['name' => 'Home First', 'sort_order' => 1]);
    Trustee::factory()->create(['name' => 'Not Flagged', 'sort_order' => 0]);
    Trustee::factory()->onHome()->disabled()->create(['name' => 'Flagged Disabled', 'sort_order' => 0]);

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Home First', 'Home Second'])
        ->assertDontSee('Home Third')
        ->assertDontSee('Not Flagged')
        ->assertDontSee('Flagged Disabled');
});

it('hides the Management group while the module is off', function () {
    Module::shouldReceive('find')->andReturn(null);

    expect(collect(app(SiteMenu::class)->main())->pluck('label'))->not->toContain('Management')->toContain('Home', 'Members');
});

it('nests the committees in their own accordion on mobile', function () {
    Committee::factory()->create(['name' => 'Youth Committee', 'slug' => 'youth']);

    $html = $this->get('/management/past-chairmen')->getContent();
    $mobile = substr($html, strpos($html, 'id="mobile-nav"'));

    expect($mobile)->toMatch('/x-data="\{ open: false \}">\s*<button[^>]*>\s*Committee\s/')
        ->toContain('Youth Committee');
});
