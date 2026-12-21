<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Modules\Management\Database\Seeders\CommitteeSeeder;
use Modules\Management\Database\Seeders\ManagementColumnSeeder;
use Modules\Management\Database\Seeders\ManagementMenuSeeder;
use Modules\Management\Models\Committee;
use Modules\Management\Models\CommitteeMember;
use Modules\Website\Services\SiteMenu;

beforeEach(function () {
    Cache::flush();
    $this->seed(ManagementMenuSeeder::class);
    $this->seed(ManagementColumnSeeder::class);
    actingAsAdmin();
});

function committeeNames(): array
{
    return app(SiteMenu::class)->committees()->pluck('name')->all();
}

it('renders the grid create edit and sort screens with the member count', function () {
    $committee = Committee::factory()->create(['name' => 'Youth Committee']);
    CommitteeMember::factory()->count(2)->for($committee)->create();

    $this->get(route('admin.committee.index'))->assertOk()
        ->assertSee('Youth Committee')
        ->assertSee(route('admin.committee.members', $committee->id), false);
    $this->get(route('admin.committee.create'))->assertOk()->assertSee('formated-textarea', false);
    $this->get(route('admin.committee.edit', $committee->id))->assertOk()->assertSee($committee->slug);
    $this->get(route('admin.committee.sort'))->assertOk()->assertSee('Youth Committee');
});

it('keeps the description markup and flushes the menu on create rename and delete', function () {
    expect(committeeNames())->toBe([]);

    $this->post(route('admin.committee.store'), ['committee' => [
        'name' => 'Youth Committee', 'slug' => 'youth', 'description' => '<p><strong>Hello</strong></p>', 'status' => 1,
    ]])->assertRedirect();

    $committee = Committee::where('slug', 'youth')->firstOrFail();
    expect($committee->description)->toBe('<p><strong>Hello</strong></p>')->and(committeeNames())->toBe(['Youth Committee']);

    $this->put(route('admin.committee.update', $committee->id), ['committee' => ['name' => 'Youth Wing', 'slug' => 'youth', 'status' => 1]])->assertRedirect();
    expect(committeeNames())->toBe(['Youth Wing']);

    $this->post(route('admin.committee.update_status'), ['id' => $committee->id, 'status' => 2]);
    expect(committeeNames())->toBe([]);

    $this->post(route('admin.committee.update_status'), ['id' => $committee->id, 'status' => 1]);
    $this->delete(route('admin.committee.delete', $committee->id));
    expect(committeeNames())->toBe([])->and(Committee::withTrashed()->count())->toBe(1);
});

it('flushes the menu after a bulk delete and a reorder', function () {
    $a = Committee::factory()->create(['name' => 'A', 'sort_order' => 1]);
    $b = Committee::factory()->create(['name' => 'B', 'sort_order' => 2]);
    expect(committeeNames())->toBe(['A', 'B']);

    $this->postJson(route('admin.committee.sort.save'), ['order' => [$b->id, $a->id]])->assertJson(['type' => 'success']);
    expect(committeeNames())->toBe(['B', 'A']);

    $this->delete(route('admin.committee.mass_delete'), ['idsToDelete' => (string) $b->id]);
    expect(committeeNames())->toBe(['A']);
});

it('rejects a slug already used even by a deleted committee', function () {
    Committee::factory()->create(['slug' => 'youth'])->delete();

    $this->post(route('admin.committee.store'), ['committee' => ['name' => 'Youth', 'slug' => 'youth', 'status' => 1]])
        ->assertSessionHasErrors(['committee.slug' => trans('management::committee.messages.slug_taken')]);
});

it('requires a name and a clean slug', function () {
    $this->post(route('admin.committee.store'), ['committee' => ['slug' => 'has space/slash', 'status' => 1]])
        ->assertSessionHasErrors(['committee.name', 'committee.slug']);
});

it('moves editor images out of the temp folder', function () {
    $public = storage_path('framework/testing/public-'.uniqid());
    $temp = config('core.summernote_temp_folder_name');
    File::ensureDirectoryExists("$public/storage/$temp");
    File::put("$public/storage/$temp/pic.jpg", 'x');
    app()->usePublicPath($public);

    $this->post(route('admin.committee.store'), ['committee' => [
        'name' => 'Pics', 'slug' => 'pics', 'description' => "<p><img src=\"/storage/$temp/pic.jpg\"></p>", 'status' => 1,
    ]]);

    expect(Committee::where('slug', 'pics')->value('description'))->toContain('/storage/management/committees/pic.jpg')
        ->and(File::exists("$public/storage/management/committees/pic.jpg"))->toBeTrue();

    File::deleteDirectory($public);
});

it('seeds the website committee once and leaves a deleted one deleted', function () {
    $this->seed(CommitteeSeeder::class);
    Committee::where('slug', 'website-committee')->firstOrFail()->delete();
    $this->seed(CommitteeSeeder::class);

    expect(Committee::count())->toBe(0)->and(Committee::withTrashed()->count())->toBe(1);
});
