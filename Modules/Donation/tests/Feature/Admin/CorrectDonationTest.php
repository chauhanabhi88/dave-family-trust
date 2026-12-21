<?php

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    actingAsAdmin();
});

it('corrects a waiting donation and keeps what was first submitted', function () {
    $donation = storedDonation(['amount' => 1000, 'payment_date' => '2026-05-10']);

    $this->post(route('admin.donation.correct', $donation->id), ['amount' => '1100', 'payment_date' => '09-05-2026', 'reason' => 'Statement shows 1100'])
        ->assertSessionHas('success');
    $this->post(route('admin.donation.correct', $donation->id), ['amount' => '1200', 'payment_date' => '09-05-2026', 'reason' => 'Again']);

    $donation->refresh();
    expect((float) $donation->amount)->toBe(1200.0)
        ->and((float) $donation->amount_corrected_from)->toBe(1000.0)
        ->and($donation->payment_date->format('Y-m-d'))->toBe('2026-05-09')
        ->and($donation->admin_note)->toContain('Statement shows 1100')->toContain('Again');

    $this->get(route('admin.donation.view', $donation->id))->assertSee('Statement shows 1100');
});

it('needs a reason', function () {
    $donation = storedDonation();

    $this->post(route('admin.donation.correct', $donation->id), ['amount' => '1100', 'payment_date' => '09-05-2026', 'reason' => ''])
        ->assertSessionHasErrorsIn('correct', 'reason');
});

it('changes nothing once verified', function () {
    $donation = storedDonation(['amount' => 1000], 'verified');

    $this->post(route('admin.donation.correct', $donation->id), ['amount' => '1', 'payment_date' => '09-05-2026', 'reason' => 'x'])
        ->assertSessionHas('error');

    expect((float) $donation->fresh()->amount)->toBe(1000.0);
});
