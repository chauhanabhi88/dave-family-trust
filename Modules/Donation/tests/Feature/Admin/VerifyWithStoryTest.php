<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Models\Donation;
use Modules\Donation\Models\DonorStory;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    Mail::fake();
});

function verifyAndPublish(Donation $donation, array $story = [])
{
    return test()->post(route('admin.donation.verify', $donation->id), [
        'upi_reference' => '412345678901', 'publish_story' => '1', 'story' => $story,
    ]);
}

it('publishes a story with the donor photo cropped for the website', function () {
    actingAsAdmin();
    $donation = storedDonation(Donation::factory()->withDonorPhoto()->make(['amount' => 5000, 'consent_show_amount' => config('core.yes')])->getAttributes());
    Storage::disk('local')->put($donation->donor_photo_path, UploadedFile::fake()->image('me.jpg', 900, 900)->getContent());

    verifyAndPublish($donation, ['donor_name' => 'The Patel family', 'purpose' => 'Temple', 'show_amount' => '1', 'use_photo' => '1'])
        ->assertSessionHasNoErrors();

    $story = DonorStory::sole();
    expect($story->donation_id)->toBe($donation->id)
        ->and($story->donor_name)->toBe('The Patel family')
        ->and($story->story)->toBe('In memory of our parents.')
        ->and($story->show_amount)->toBe(config('core.yes'))
        ->and($story->status)->toBe(config('core.enabled'));
    expect(getimagesizefromstring(Storage::disk('public')->get($story->photo))[0])->toBe(1000)
        ->and(getimagesizefromstring(Storage::disk('public')->get($story->photo))[1])->toBe(1200)
        ->and(getimagesizefromstring(Storage::disk('public')->get($story->photo_thumb))[0])->toBe(500);
});

it('cannot show the amount the donor kept private', function () {
    actingAsAdmin();
    $donation = storedDonation(Donation::factory()->withConsent()->make()->getAttributes());

    verifyAndPublish($donation, ['show_amount' => '1']);

    expect(DonorStory::sole()->show_amount)->toBe(config('core.no'));
});

it('creates no story without consent', function () {
    actingAsAdmin();
    $donation = storedDonation();

    verifyAndPublish($donation);

    expect($donation->fresh()->isVerified())->toBeTrue()->and(DonorStory::count())->toBe(0);
    $this->post(route('admin.donation.create_story', $donation->id))->assertSessionHas('error');
});

it('creates no story for an admin who may not add stories', function () {
    actingAsAdmin(['admin.donation.view', 'admin.donation.verify']);
    $donation = storedDonation(Donation::factory()->withConsent()->make()->getAttributes());

    verifyAndPublish($donation);

    expect($donation->fresh()->isVerified())->toBeTrue()->and(DonorStory::count())->toBe(0);
});

it('can add the story later, once', function () {
    actingAsAdmin();
    $donation = storedDonation(Donation::factory()->verified()->withConsent()->make()->getAttributes());

    $this->post(route('admin.donation.create_story', $donation->id))->assertSessionHas('success');
    $this->post(route('admin.donation.create_story', $donation->id));

    expect(DonorStory::count())->toBe(1);
});
