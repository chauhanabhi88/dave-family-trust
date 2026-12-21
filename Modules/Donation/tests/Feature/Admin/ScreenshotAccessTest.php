<?php

require_once __DIR__.'/../../support.php';

beforeEach(fn () => approvedPaymentDetails());

it('serves the screenshot to a permitted admin only, never cached', function () {
    $donation = storedDonation();

    actingAsAdmin(['admin.donation.view']);
    $response = $this->get(route('admin.donation.screenshot', $donation->id))->assertOk();

    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
});

it('refuses an admin without the permission', function () {
    $donation = storedDonation();
    actingAsAdmin(['admin.donation.index']);

    $this->get(route('admin.donation.screenshot', $donation->id))->assertForbidden();
});

it('sends a visitor to the admin login', function () {
    $donation = storedDonation();

    $this->get(route('admin.donation.screenshot', $donation->id))->assertRedirect(route('backend_login'));
});
