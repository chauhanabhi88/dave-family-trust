<?php

require_once __DIR__.'/../../support.php';

use Modules\Donation\Repositories\DonationRepository;

beforeEach(function () {
    approvedPaymentDetails();
    actingAsAdmin();
});

it('marks a refund, hides the story and keeps the receipt number', function () {
    $donation = storedDonation(['amount' => 5000], 'verified');
    $story = publishedStory(['source' => config('donation.story_sources.website'), 'donation_id' => $donation->id]);
    $number = $donation->receipt_no;

    $this->post(route('admin.donation.refund', $donation->id), ['note' => 'Returned by NEFT'])->assertSessionHas('success');

    expect($donation->fresh()->status)->toBe(config('donation.status.refunded'))
        ->and($donation->fresh()->receipt_no)->toBe($number)
        ->and($story->fresh()->status)->toBe(config('core.disabled'))
        ->and(app(DonationRepository::class)->dashboardFigures()['today']['count'])->toBe(0);
});

it('needs a note and a verified donation', function () {
    $donation = storedDonation(state: 'verified');
    $this->post(route('admin.donation.refund', $donation->id), ['note' => ''])->assertSessionHasErrorsIn('refund', 'note');

    $pending = storedDonation();
    $this->post(route('admin.donation.refund', $pending->id), ['note' => 'x'])->assertSessionHas('error');

    expect($pending->fresh()->isPending())->toBeTrue();
});
