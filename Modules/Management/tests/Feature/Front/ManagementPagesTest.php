<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Management\Models\Committee;
use Modules\Management\Models\CommitteeMember;
use Modules\Management\Models\PastChairman;
use Modules\Management\Models\Trustee;

beforeEach(function () {
    Storage::fake('public');
    Cache::flush();
});

dataset('people pages', [
    'past chairmen' => ['management.past_chairmen', PastChairman::class],
    'trustees' => ['management.trustees', Trustee::class],
]);

it('lists enabled people in sort order with a tel link and a default avatar', function (string $route, string $model) {
    $model::factory()->create(['name' => 'Second Person', 'sort_order' => 2, 'mobile' => null]);
    $model::factory()->create(['name' => 'First Person', 'sort_order' => 1, 'mobile' => '+91 98765 43210', 'designation' => 'Chairman']);
    $model::factory()->disabled()->create(['name' => 'Disabled Person']);
    $model::factory()->create(['name' => 'Deleted Person'])->delete();

    $this->get(route($route))
        ->assertOk()
        ->assertSeeInOrder(['First Person', 'Chairman', 'Second Person'])
        ->assertSee('href="tel:+919876543210"', false)
        ->assertSee('aria-label="First Person"', false)
        ->assertDontSee('Disabled Person')
        ->assertDontSee('Deleted Person');
})->with('people pages');

it('shows the empty state', function (string $route) {
    $this->get(route($route))->assertOk()->assertSee(trans('management::frontend.empty'));
})->with('people pages');

it('shows a committee with its description and enabled members in order', function () {
    $committee = Committee::factory()->create([
        'name' => 'Youth Committee', 'slug' => 'youth', 'description' => '<p><em>About us</em></p>',
        'meta_title' => 'Youth SEO title', 'meta_description' => 'Youth SEO text',
    ]);
    CommitteeMember::factory()->for($committee)->create(['name' => 'Member Two', 'sort_order' => 2]);
    CommitteeMember::factory()->for($committee)->create(['name' => 'The Convener', 'role' => 'Convener', 'sort_order' => 1]);
    CommitteeMember::factory()->for($committee)->disabled()->create(['name' => 'Left Member']);
    CommitteeMember::factory()->create(['name' => 'Other Member']);

    $this->get(route('management.committee', 'youth'))
        ->assertOk()
        ->assertSee('<em>About us</em>', false)
        ->assertSee('<title>Youth SEO title', false)
        ->assertSee('Youth SEO text')
        ->assertSeeInOrder(['The Convener', 'Convener', 'Member Two'])
        ->assertDontSee('Left Member')
        ->assertDontSee('Other Member');
});

it('returns 404 for a disabled deleted or unknown committee', function () {
    Committee::factory()->disabled()->create(['slug' => 'off']);
    Committee::factory()->create(['slug' => 'gone'])->delete();

    foreach (['off', 'gone', 'never-existed'] as $slug) {
        $this->get("/management/committees/$slug")->assertNotFound();
    }
});
