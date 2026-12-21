<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Donation\Services\UpiLink;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    setModuleSettings('donation', ['upi_id' => 'changed@evil', 'upi_payee_name' => 'Someone', 'show_upi_link' => 1]);
    config(['donation.integrity.pins.upi_id' => 'trust@okbank', 'donation.integrity.pins.upi_payee_name' => 'Shree Trust & Co']);
});

it('pays the approved ID whatever the settings say', function () {
    expect((new UpiLink)->build())->toBe('upi://pay?pa=trust@okbank&pn=Shree%20Trust%20%26%20Co&cu=INR&tn=Donation');
});

it('adds the amount with two decimals', function () {
    expect((new UpiLink)->build(501))->toEndWith('&am=501.00');
});

it('is absent when switched off or without a UPI ID', function (array $settings) {
    setModuleSettings('donation', $settings);

    expect((new UpiLink)->build())->toBeNull();
})->with([[['show_upi_link' => 2]], [['upi_id' => '']]]);
