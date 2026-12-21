<?php

use Modules\Settings\Models\Settings;

require_once __DIR__.'/../../support.php';

beforeEach(fn () => approvedPaymentDetails());

it('shows the approved UPI and bank details with the form', function () {
    $this->get(route('donation.index'))
        ->assertOk()
        ->assertSee('data-upi-qr', false)
        ->assertSee('alt="UPI QR code for Shree Community Trust"', false)
        ->assertSee('trust@okbank')
        ->assertSee('123456789012')
        ->assertSee('HDFC0001234')
        ->assertSee('name="screenshot"', false)
        ->assertSee('name="form_ts"', false)
        ->assertDontSee('name="upi_reference"', false)
        ->assertDontSee('Online payment details are being updated');
});

it('builds the UPI app link from the approved ID', function () {
    $this->get(route('donation.index'))->assertSee('upi://pay?pa=trust@okbank', false);

    setModuleSettings('donation', ['show_upi_link' => config('core.no')]);

    $this->get(route('donation.index'))->assertDontSee('upi://pay', false);
});

it('leaves the bank card out when it is switched off', function () {
    setModuleSettings('donation', ['show_bank_details' => config('core.no')]);

    $this->get(route('donation.index'))->assertOk()->assertSee('trust@okbank')->assertDontSee('123456789012');
});

it('shows the details while no value has been pinned yet', function () {
    approvedPaymentDetails(pin: false);

    $this->get(route('donation.index'))->assertOk()->assertSee('trust@okbank')->assertDontSee('Online payment details are being updated');
});

it('renders before anything has been set up', function () {
    Settings::where('name', 'donation')->delete();

    $this->get(route('donation.index'))->assertOk()->assertSee('name="amount"', false)->assertSee('501');
});

it('fills in a logged-in member and keeps the page out of caches', function () {
    $member = actingAsMember(approvedMember(['first_name' => 'Meena', 'last_name' => 'Shah', 'email' => 'meena@example.com']));

    $response = $this->get(route('donation.index'))->assertOk()->assertSee('value="Meena Shah"', false)->assertSee($member->email);

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('lets a visitor page be cached normally', function () {
    expect($this->get(route('donation.index'))->headers->get('Cache-Control'))->not->toContain('no-store');
});
