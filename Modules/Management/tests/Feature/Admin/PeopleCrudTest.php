<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Management\Database\Seeders\ManagementColumnSeeder;
use Modules\Management\Database\Seeders\ManagementMenuSeeder;
use Modules\Management\Models\PastChairman;
use Modules\Management\Models\Trustee;

beforeEach(function () {
    $this->seed(ManagementMenuSeeder::class);
    $this->seed(ManagementColumnSeeder::class);
    Storage::fake('public');
    actingAsAdmin();
});

dataset('people', [
    'past chairman' => ['past_chairman', PastChairman::class, 'management/past-chairmen/'],
    'trustee' => ['trustee', Trustee::class, 'management/trustees/'],
]);

function personData(array $overrides = []): array
{
    return array_merge(['name' => "Ramesh O'Dave", 'designation' => 'Chairman', 'mobile' => '+91 98765 43210', 'status' => 1, 'show_on_home' => 2], $overrides);
}

function imageSize(string $path): array
{
    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));

    return [$width, $height];
}

it('renders the grid create edit and sort screens', function (string $entity, string $model) {
    $row = $model::factory()->create(['name' => 'Listed Person']);

    $this->get(route("admin.$entity.index"))->assertOk()->assertSee('Listed Person');
    $this->get(route("admin.$entity.create"))->assertOk()->assertSee($entity.'[photo]', false);
    $this->get(route("admin.$entity.edit", $row->id))->assertOk()->assertSee('Listed Person');
    $this->get(route("admin.$entity.sort"))->assertOk()->assertSee('Listed Person');
})->with('people');

it('stores a resized photo and thumbnail, replaces them and removes them', function (string $entity, string $model, string $folder) {
    $this->post(route("admin.$entity.store"), [$entity => personData(['photo' => UploadedFile::fake()->image('a.jpg', 1200, 900)])])
        ->assertRedirect();

    $row = $model::firstOrFail();
    [$photo, $thumb] = [$row->photo, $row->photo_thumb];

    expect($row->name)->toBe("Ramesh O'Dave")
        ->and($photo)->toStartWith($folder)
        ->and(imageSize($photo))->toBe([600, 450])
        ->and(imageSize($thumb))->toBe([300, 300]);

    $this->put(route("admin.$entity.update", $row->id), [$entity => personData(['photo' => UploadedFile::fake()->image('b.jpg', 400, 400)])])
        ->assertRedirect();

    $row->refresh();
    Storage::disk('public')->assertMissing([$photo, $thumb]);
    Storage::disk('public')->assertExists([$row->photo, $row->photo_thumb]);
    [$photo, $thumb] = [$row->photo, $row->photo_thumb];

    $this->put(route("admin.$entity.update", $row->id), [$entity => personData(['remove_photo' => 1])])->assertRedirect();

    expect($row->fresh()->photo)->toBeNull()->and($row->fresh()->photo_thumb)->toBeNull();
    Storage::disk('public')->assertMissing([$photo, $thumb]);
})->with('people');

it('keeps the photo when other fields or the status change', function (string $entity, string $model) {
    Storage::disk('public')->put('keep.jpg', 'x');
    $row = $model::factory()->create(['photo' => 'keep.jpg']);

    $this->put(route("admin.$entity.update", $row->id), [$entity => personData(['name' => 'Renamed', 'sort_order' => ''])])->assertRedirect();
    $this->post(route("admin.$entity.update_status"), ['id' => $row->id, 'status' => 2]);

    $row->refresh();
    expect($row->photo)->toBe('keep.jpg')->and($row->name)->toBe('Renamed')->and($row->status)->toBe(2)->and($row->sort_order)->toBe(0);
    Storage::disk('public')->assertExists('keep.jpg');
})->with('people');

it('validates name designation mobile and photo', function (string $entity) {
    $this->post(route("admin.$entity.store"), [$entity => [
        'mobile' => 'not a number', 'status' => 1, 'show_on_home' => 1,
        'photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
    ]])->assertSessionHasErrors(["$entity.name", "$entity.designation", "$entity.mobile", "$entity.photo"]);
})->with('people');

it('soft deletes and keeps the photo file', function (string $entity, string $model) {
    Storage::disk('public')->put('keep.jpg', 'x');
    $first = $model::factory()->create(['photo' => 'keep.jpg']);
    $second = $model::factory()->create();

    $this->delete(route("admin.$entity.delete", $first->id))->assertRedirect();
    $this->delete(route("admin.$entity.mass_delete"), ['idsToDelete' => (string) $second->id])->assertRedirect();

    expect($model::count())->toBe(0)->and($model::withTrashed()->count())->toBe(2);
    Storage::disk('public')->assertExists('keep.jpg');
})->with('people');

it('saves a dragged order', function (string $entity, string $model) {
    [$a, $b, $c] = $model::factory()->count(3)->create()->all();

    $this->postJson(route("admin.$entity.sort.save"), ['order' => [$c->id, $a->id, $b->id]])->assertJson(['type' => 'success']);

    expect($model::orderBy('sort_order')->pluck('id')->all())->toBe([$c->id, $a->id, $b->id]);
})->with('people');

it('filters the grid by name', function (string $entity, string $model) {
    $model::factory()->create(['name' => 'Alpha Shah']);
    $model::factory()->create(['name' => 'Beta Patel']);

    $html = $this->post(route("admin.$entity.filters"), ['name' => 'Alpha'])->json('content.html');

    expect($html)->toContain('Alpha Shah')->not->toContain('Beta Patel');
})->with('people');

it('saves show on home for a trustee and filters by it', function () {
    $this->post(route('admin.trustee.store'), ['trustee' => personData(['name' => 'Home Trustee', 'show_on_home' => 1])])->assertRedirect();
    Trustee::factory()->create(['name' => 'Other Trustee']);

    expect(Trustee::where('name', 'Home Trustee')->value('show_on_home'))->toBe(1);

    $html = $this->post(route('admin.trustee.filters'), ['show_on_home' => 1])->json('content.html');

    expect($html)->toContain('Home Trustee')->not->toContain('Other Trustee');
});
