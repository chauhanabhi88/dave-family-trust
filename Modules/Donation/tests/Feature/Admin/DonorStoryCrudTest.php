<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Models\Donation;
use Modules\Donation\Models\DonorStory;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    $this->admin = actingAsAdmin();
});

/**
 * @param  array<string, mixed>  $story
 * @return array<string, mixed>
 */
function storyForm(array $story = [], array $extra = []): array
{
    return ['donor_story' => array_merge([
        'donor_name' => 'Kanji Bhai', 'city' => 'Surat', 'purpose' => 'Hall', 'story' => 'Gave for the hall.',
        'donation_date' => '10-05-2026', 'amount' => '2500', 'show_amount' => '1', 'is_featured' => '2',
        'status' => '1', 'consent_confirmed' => '1',
    ], $story)] + $extra;
}

it('renders the list and forms', function () {
    $story = publishedStory();

    $this->get(route('admin.donor_story.index'))->assertOk();
    $this->get(route('admin.donor_story.create'))->assertOk()->assertSee('They are not recorded as donations');
    $this->get(route('admin.donor_story.edit', $story->id))->assertOk();
    $this->get(route('admin.donor_story.sort'))->assertOk()->assertSee($story->donor_name);
});

it('adds an offline story with a photo and records who confirmed consent', function () {
    $this->post(route('admin.donor_story.store'), storyForm(extra: ['photo' => UploadedFile::fake()->image('k.jpg', 800, 800)]))
        ->assertRedirect(route('admin.donor_story.index'))
        ->assertSessionHas('success');

    $story = DonorStory::sole();
    expect($story->source)->toBe(config('donation.story_sources.manual'))
        ->and($story->donation_date->format('Y-m-d'))->toBe('2026-05-10')
        ->and($story->consent_recorded_by)->toBe($this->admin->id)
        ->and(Donation::count())->toBe(0);
    Storage::disk('public')->assertExists([$story->photo, $story->photo_thumb]);
});

it('needs the consent tick for an offline story', function () {
    $this->post(route('admin.donor_story.store'), storyForm(['consent_confirmed' => null]))
        ->assertSessionHasErrors('donor_story.consent_confirmed');

    expect(DonorStory::count())->toBe(0);
});

it('replaces and removes the photo, deleting the old files', function () {
    $this->post(route('admin.donor_story.store'), storyForm(extra: ['photo' => UploadedFile::fake()->image('a.jpg', 800, 800)]));
    $story = DonorStory::sole();
    $first = $story->photo;

    $this->put(route('admin.donor_story.update', $story->id), storyForm(extra: ['photo' => UploadedFile::fake()->image('b.jpg', 700, 700)]));
    $second = $story->fresh()->photo;
    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);

    $this->put(route('admin.donor_story.update', $story->id), storyForm(extra: ['remove_photo' => '1']));
    expect($story->fresh()->photo)->toBeNull();
    Storage::disk('public')->assertMissing($second);
});

it('keeps the amount and date of a website donation', function () {
    $donation = Donation::factory()->verified()->withConsent(amount: true)->create(['amount' => 9000, 'payment_date' => '2026-04-02']);
    $story = publishedStory(['source' => config('donation.story_sources.website'), 'donation_id' => $donation->id, 'amount' => 9000, 'donation_date' => '2026-04-02']);

    $this->put(route('admin.donor_story.update', $story->id), storyForm(['amount' => '1', 'donation_date' => '01-01-2026', 'donor_name' => 'New name']))
        ->assertSessionHasNoErrors();

    $story->refresh();
    expect((float) $story->amount)->toBe(9000.0)
        ->and($story->donation_date->format('Y-m-d'))->toBe('2026-04-02')
        ->and($story->donor_name)->toBe('New name');
});

it('will not switch on a story without consent', function () {
    $story = publishedStory(['consent_confirmed' => config('core.no')]);
    expect($story->status)->toBe(config('core.disabled'));

    $this->post(route('admin.donor_story.update_status'), ['id' => $story->id, 'status' => config('core.enabled')])->assertOk();

    expect($story->fresh()->status)->toBe(config('core.disabled'));
});

it('toggles, reorders and soft deletes, refreshing the wall each time', function () {
    $story = publishedStory();
    $other = publishedStory();

    Cache::put('donation.wall', collect(), 600);
    $this->post(route('admin.donor_story.update_status'), ['id' => $story->id, 'status' => config('core.disabled')])->assertOk();
    expect($story->fresh()->status)->toBe(config('core.disabled'))->and(Cache::has('donation.wall'))->toBeFalse();

    $this->post(route('admin.donor_story.sort.save'), ['order' => [$other->id, $story->id]])->assertOk();
    expect($other->fresh()->sort_order)->toBeLessThan($story->fresh()->sort_order);

    $this->delete(route('admin.donor_story.delete', $story->id))->assertRedirect(route('admin.donor_story.index'));
    expect(DonorStory::find($story->id))->toBeNull()->and(DonorStory::withTrashed()->find($story->id))->not->toBeNull();
});
