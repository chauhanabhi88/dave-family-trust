<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Database\Seeders\WebsiteColumnSeeder;
use Modules\Website\Database\Seeders\WebsiteMenuSeeder;
use Modules\Website\Models\Advertisement;
use Modules\Website\Models\Bulletin;
use Modules\Website\Models\ImportantDate;
use Modules\Website\Models\StudentAchievement;
use Modules\Website\Models\TravelDistance;

beforeEach(function () {
    $this->seed(WebsiteMenuSeeder::class);
    $this->seed(WebsiteColumnSeeder::class);
    Storage::fake('public');
    actingAsAdmin();
});

it('lists every entity grid', function (string $entity) {
    $this->get(route("admin.$entity.index"))->assertOk();
})->with(['important_date', 'bulletin', 'travel_distance', 'advertisement', 'student_corner']);

it('renders the create form for every entity', function (string $entity) {
    $this->get(route("admin.$entity.create"))->assertOk();
})->with(['important_date', 'bulletin', 'travel_distance', 'advertisement', 'student_corner']);

it('creates updates toggles and deletes an important date', function () {
    $this->post(route('admin.important_date.store'), ['important_date' => [
        'date_label' => '12 Jan', 'title' => 'Utsav', 'event_date' => '12-01-2027', 'status' => 1,
    ]])->assertRedirect();

    $row = ImportantDate::firstOrFail();
    expect($row->event_date->toDateString())->toBe('2027-01-12');

    $this->put(route('admin.important_date.update', $row->id), ['important_date' => [
        'date_label' => '13 Jan', 'title' => 'Utsav 2', 'event_date' => '13-01-2027', 'status' => 1,
    ]])->assertRedirect();
    expect($row->fresh()->title)->toBe('Utsav 2');

    $this->post(route('admin.important_date.update_status'), ['id' => $row->id, 'status' => 2]);
    expect($row->fresh()->status)->toBe(2)
        ->and($row->fresh()->event_date->toDateString())->toBe('2027-01-13');

    $this->delete(route('admin.important_date.delete', $row->id));
    expect(ImportantDate::count())->toBe(0);
});

it('requires a title for an important date', function () {
    $this->post(route('admin.important_date.store'), ['important_date' => ['date_label' => 'x', 'status' => 1]])
        ->assertSessionHasErrors('important_date.title');
});

it('stores a bulletin pdf and deletes the old file on replace', function () {
    $this->post(route('admin.bulletin.store'), ['bulletin' => [
        'title' => 'Jan bulletin', 'type' => 1, 'publish_date' => '01-01-2027', 'show_on_home' => 1, 'status' => 1,
        'file' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'),
    ]])->assertRedirect();

    $bulletin = Bulletin::firstOrFail();
    Storage::disk('public')->assertExists($bulletin->file);
    $old = $bulletin->file;

    $this->put(route('admin.bulletin.update', $bulletin->id), ['bulletin' => [
        'title' => 'Jan bulletin', 'type' => 1, 'publish_date' => '01-01-2027', 'show_on_home' => 1, 'status' => 1,
        'file' => UploadedFile::fake()->create('b.pdf', 100, 'application/pdf'),
    ]])->assertRedirect();

    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists($bulletin->fresh()->file);
});

it('rejects a non-pdf bulletin file', function () {
    $this->post(route('admin.bulletin.store'), ['bulletin' => [
        'title' => 'x', 'type' => 1, 'publish_date' => '01-01-2027', 'show_on_home' => 1, 'status' => 1,
        'file' => UploadedFile::fake()->image('a.jpg'),
    ]])->assertSessionHasErrors('bulletin.file');
    expect(Bulletin::count())->toBe(0);
});

it('creates a travel distance', function () {
    $this->post(route('admin.travel_distance.store'), ['travel_distance' => ['city' => 'Surat', 'distance_km' => 270, 'status' => 1]])
        ->assertRedirect();
    expect(TravelDistance::firstOrFail()->city)->toBe('Surat');
});

it('requires both dates for an advertisement and refuses a javascript link', function () {
    $this->post(route('admin.advertisement.store'), ['advertisement' => [
        'title' => 'Ad', 'status' => 1, 'link_url' => 'javascript:alert(1)',
        'image' => UploadedFile::fake()->image('a.jpg', 800, 800),
    ]])->assertSessionHasErrors(['advertisement.start_date', 'advertisement.end_date', 'advertisement.link_url']);
});

it('rejects an end date before the start date', function () {
    $this->post(route('admin.advertisement.store'), ['advertisement' => [
        'title' => 'Ad', 'status' => 1, 'start_date' => '10-01-2027', 'end_date' => '01-01-2027',
        'image' => UploadedFile::fake()->image('a.jpg', 800, 800),
    ]])->assertSessionHasErrors('advertisement.end_date');
});

it('stores an advertisement image fitted without cropping', function () {
    $this->post(route('admin.advertisement.store'), ['advertisement' => [
        'title' => 'Ad', 'status' => 1, 'start_date' => '01-01-2027', 'end_date' => '10-01-2027',
        'link_url' => 'https://example.com', 'image' => UploadedFile::fake()->image('a.jpg', 2000, 1000),
    ]])->assertRedirect();

    $ad = Advertisement::firstOrFail();
    Storage::disk('public')->assertExists($ad->image);
    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($ad->image));
    expect($width)->toBeLessThanOrEqual(1000)
        ->and(round($width / $height, 1))->toBe(2.0);
});

it('reports live scheduled and expired advertisement states', function () {
    $this->travelTo(now()->setDate(2027, 1, 15));

    expect(Advertisement::factory()->create(['start_date' => '2027-01-10', 'end_date' => '2027-01-20'])->live_state)->toBe('live')
        ->and(Advertisement::factory()->create(['start_date' => '2027-01-20', 'end_date' => '2027-01-25'])->live_state)->toBe('scheduled')
        ->and(Advertisement::factory()->create(['start_date' => '2027-01-01', 'end_date' => '2027-01-14'])->live_state)->toBe('expired');
});

it('refuses to publish a student without guardian consent', function () {
    $this->post(route('admin.student_corner.store'), ['student_corner' => [
        'student_name' => 'Riya', 'category' => 1, 'achievement' => 'First rank', 'achievement_date' => '01-01-2026',
        'show_on_home' => 1, 'status' => 1,
        'photo' => UploadedFile::fake()->image('p.jpg', 800, 960),
    ]])->assertSessionHasErrors('student_corner.guardian_consent');
    expect(StudentAchievement::count())->toBe(0);
});

it('records who ticked the consent and crops the photo', function () {
    $admin = actingAsAdmin();
    $this->post(route('admin.student_corner.store'), ['student_corner' => [
        'student_name' => 'Riya', 'category' => 1, 'achievement' => 'First rank', 'achievement_date' => '01-01-2026',
        'show_on_home' => 1, 'status' => 1, 'guardian_consent' => 1,
        'photo' => UploadedFile::fake()->image('p.jpg', 1500, 1500),
    ]])->assertRedirect();

    $row = StudentAchievement::firstOrFail();
    expect($row->consent_recorded_by)->toBe($admin->id)
        ->and($row->consent_recorded_at)->not->toBeNull();
    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($row->photo));
    expect([$width, $height])->toBe([1000, 1200]);
});

it('rejects a future achievement date', function () {
    $this->post(route('admin.student_corner.store'), ['student_corner' => [
        'student_name' => 'Riya', 'category' => 1, 'achievement' => 'x', 'achievement_date' => now()->addYear()->format('d-m-Y'),
        'show_on_home' => 1, 'status' => 2,
        'photo' => UploadedFile::fake()->image('p.jpg', 800, 960),
    ]])->assertSessionHasErrors('student_corner.achievement_date');
});

it('never leaves a student enabled without consent at model level', function () {
    $row = StudentAchievement::factory()->create();
    $row->update(['guardian_consent' => 2, 'status' => 1]);

    expect($row->fresh()->status)->toBe(2);
});

it('saves a new sort order', function () {
    $a = ImportantDate::factory()->create(['sort_order' => 1]);
    $b = ImportantDate::factory()->create(['sort_order' => 2]);

    $this->get(route('admin.important_date.sort'))->assertOk();
    $this->post(route('admin.important_date.sort.save'), ['order' => [$b->id, $a->id]])->assertSuccessful();

    expect($b->fresh()->sort_order)->toBeLessThan($a->fresh()->sort_order);
});

it('redirects the welcome shortcut to the block editor', function () {
    $this->get(route('admin.website.welcome'))->assertRedirect();
});

it('denies every backend route without its permission', function (string $entity) {
    actingAsAdmin(['admin.dashboard.index']);
    $this->get(route("admin.$entity.index"))->assertForbidden();
})->with(['important_date', 'bulletin', 'travel_distance', 'advertisement', 'student_corner']);
