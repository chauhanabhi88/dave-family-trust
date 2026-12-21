<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Emails\DonationMail;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    Mail::fake();
    actingAsAdmin();
});

it('rejects with a reason, tells the donor and keeps the record', function () {
    $donation = storedDonation();

    $this->post(route('admin.donation.reject', $donation->id), ['reason' => 'No such payment'])->assertSessionHas('success');

    $donation->refresh();
    expect($donation->status)->toBe(config('donation.status.rejected'))
        ->and($donation->rejection_reason)->toBe('No such payment')
        ->and($donation->receipt_no)->toBeNull();
    Storage::disk('local')->assertExists($donation->screenshot_path);
    Mail::assertQueued(DonationMail::class, fn (DonationMail $mail) => $mail->slug === 'donation-rejected' && $mail->params['reason'] === 'No such payment');
});

it('needs a reason and a waiting donation', function () {
    $donation = storedDonation();
    $this->post(route('admin.donation.reject', $donation->id), ['reason' => ''])->assertSessionHasErrorsIn('reject', 'reason');

    $verified = storedDonation(state: 'verified');
    $this->post(route('admin.donation.reject', $verified->id), ['reason' => 'x'])->assertSessionHas('error');

    expect($verified->fresh()->isVerified())->toBeTrue();
    Mail::assertNothingQueued();
});
