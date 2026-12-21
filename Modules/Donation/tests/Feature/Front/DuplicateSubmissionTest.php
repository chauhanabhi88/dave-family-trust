<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Modules\Donation\Models\Donation;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    Mail::fake();
});

it('refuses the same screenshot file while the first donation is open', function () {
    $file = UploadedFile::fake()->image('payment.png', 400, 700);

    $this->post(route('donation.store'), donationPayload(['screenshot' => $file]))->assertSessionHasNoErrors();
    $this->post(route('donation.store'), donationPayload(['screenshot' => $file, 'amount' => '2001']))->assertSessionHasErrors('screenshot');

    expect(Donation::count())->toBe(1);

    Donation::sole()->update(['status' => config('donation.status.rejected')]);

    $this->post(route('donation.store'), donationPayload(['screenshot' => $file]))->assertSessionHasNoErrors();
    expect(Donation::count())->toBe(2);
});

it('flags the same mobile, amount and date without refusing it', function () {
    $this->post(route('donation.store'), donationPayload());
    $this->post(route('donation.store'), donationPayload(['screenshot' => UploadedFile::fake()->image('other.png', 500, 800)]))->assertSessionHasNoErrors();

    expect(Donation::count())->toBe(2)->and(Donation::first()->duplicates()->count())->toBe(1);
});
