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

it('keeps the photo privately, and only with consent', function () {
    $this->post(route('donation.store'), donationPayload([
        'consent_show_name' => '1', 'consent_show_amount' => '1', 'donor_photo' => UploadedFile::fake()->image('me.jpg', 600, 800),
    ]))->assertSessionHasNoErrors();

    $donation = Donation::sole();
    expect($donation->consent_show_name)->toBe(1)->and($donation->consent_show_amount)->toBe(1);
    Storage::disk('local')->assertExists($donation->donor_photo_path);
    Storage::disk('public')->assertMissing($donation->donor_photo_path);
    expect(DonorStory::count())->toBe(0);
});

it('ignores the photo and the amount consent without consent to be shown', function () {
    $this->post(route('donation.store'), donationPayload([
        'consent_show_amount' => '1', 'donor_photo' => UploadedFile::fake()->create('virus.exe', 10),
    ]))->assertSessionHasNoErrors();

    $donation = Donation::sole();
    expect($donation->donor_photo_path)->toBeNull()
        ->and($donation->consent_show_name)->toBe(config('core.no'))
        ->and($donation->consent_show_amount)->toBe(config('core.no'));
});

it('strips markup from the message', function () {
    $this->post(route('donation.store'), donationPayload(['donor_message' => '<script>alert(1)</script>Jay Shree Krishna']));

    expect(Donation::sole()->donor_message)->toBe('alert(1)Jay Shree Krishna');
});
