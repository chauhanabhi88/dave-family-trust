<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Emails\IntegrityAlertMail;
use Modules\Donation\Models\DonationIntegrityCheck;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    Mail::fake();
});

it('hides every payment card when a setting differs from the approved value', function (string $key, string $value) {
    setModuleSettings('donation', [$key => $value]);

    $this->get(route('donation.index'))
        ->assertOk()
        ->assertSee('Online payment details are being updated')
        ->assertDontSee($value)
        ->assertDontSee('trust@okbank')
        ->assertDontSee('123456789012')
        ->assertDontSee('data-upi-qr', false)
        ->assertSee('name="screenshot"', false);

    expect(DonationIntegrityCheck::latest('id')->first()->result)->toBe(DonationIntegrityCheck::MISMATCH);
})->with([
    'UPI ID' => ['upi_id', 'thief@evil'],
    'account number' => ['bank_account_number', '999999999999'],
    'IFSC' => ['bank_ifsc', 'EVIL0009999'],
]);

it('notices a QR file replaced under the same name', function () {
    $this->get(route('donation.index'))->assertDontSee('Online payment details are being updated');

    Storage::disk('public')->put('settings/donation/qr.png', 'another-qr-of-a-different-size');

    $this->get(route('donation.index'))->assertSee('Online payment details are being updated');
});

it('notices another payment address written into the page text', function () {
    setModuleSettings('donation', ['payment_instructions' => 'Or pay to helper@ybl directly']);

    $this->get(route('donation.index'))->assertSee('Online payment details are being updated')->assertDontSee('helper@ybl');
});

it('hides only the wrong value when protection is set to warn', function () {
    config(['donation.integrity.fail_closed' => false]);
    setModuleSettings('donation', ['upi_id' => 'thief@evil']);

    $this->get(route('donation.index'))
        ->assertOk()
        ->assertDontSee('thief@evil')
        ->assertSee('123456789012')
        ->assertDontSee('Online payment details are being updated');
});

it('alerts once, without printing any full value', function () {
    setModuleSettings('donation', ['upi_id' => 'thief@evil']);

    $this->get(route('donation.index'));
    $this->get(route('donation.index'));

    Mail::assertSent(IntegrityAlertMail::class, 1);
    Mail::assertSent(IntegrityAlertMail::class, function (IntegrityAlertMail $mail) {
        $html = $mail->render();

        return $mail->hasTo('alerts@example.com') && ! str_contains($html, 'thief@evil') && ! str_contains($html, 'trust@okbank');
    });

    $logged = json_encode(DonationIntegrityCheck::all()->toArray());
    expect($logged)->not->toContain('thief@evil')->not->toContain('trust@okbank');
});
