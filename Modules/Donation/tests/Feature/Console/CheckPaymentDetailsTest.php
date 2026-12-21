<?php

use Illuminate\Support\Facades\Mail;
use Modules\Donation\Emails\IntegrityAlertMail;
use Modules\Donation\Emails\IntegrityResolvedMail;
use Modules\Donation\Emails\PendingDigestMail;
use Modules\Donation\Models\DonationIntegrityCheck;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    Mail::fake();
});

it('passes on an approved setup, including the page as rendered', function () {
    $this->artisan('donation:check-payment-details')->assertSuccessful();

    $check = DonationIntegrityCheck::latest('id')->first();
    expect($check->result)->toBe(DonationIntegrityCheck::OK)
        ->and($check->trigger)->toBe('cron')
        ->and($check->details['rendered_page']['status'])->toBe('ok');
    Mail::assertNothingSent();
});

it('passes the page scan with the bank card switched off', function () {
    setModuleSettings('donation', ['show_bank_details' => config('core.no')]);

    $this->artisan('donation:check-payment-details');

    expect(DonationIntegrityCheck::latest('id')->first()->result)->toBe(DonationIntegrityCheck::OK);
});

it('alerts on a mismatch, stays quiet, then says when it is resolved', function () {
    setModuleSettings('donation', ['bank_account_number' => '999999999999']);

    $this->artisan('donation:check-payment-details');
    $this->artisan('donation:check-payment-details');
    Mail::assertSent(IntegrityAlertMail::class, 1);

    $this->travel(7)->hours();
    $this->artisan('donation:check-payment-details');
    Mail::assertSent(IntegrityAlertMail::class, 2);

    setModuleSettings('donation', ['bank_account_number' => '123456789012']);
    $this->artisan('donation:check-payment-details');
    Mail::assertSent(IntegrityResolvedMail::class, 1);
});

it('keeps ninety days of history', function () {
    DonationIntegrityCheck::create(['checked_at' => now()->subDays(91), 'trigger' => 'cron', 'result' => 1, 'fingerprint' => 'x', 'details' => []]);

    $this->artisan('donation:check-payment-details');

    expect(DonationIntegrityCheck::where('fingerprint', 'x')->exists())->toBeFalse();
});

it('prints the lines to put in .env', function () {
    $this->artisan('donation:check-payment-details --pin')
        ->expectsOutput('DONATION_PIN_UPI_ID="trust@okbank"')
        ->expectsOutput('DONATION_PIN_UPI_QR_SHA256="'.hash('sha256', 'approved-qr-bytes').'"')
        ->assertSuccessful();

    expect(DonationIntegrityCheck::count())->toBe(0);
});

it('shows only masked values', function () {
    $this->artisan('donation:check-payment-details --show')
        ->doesntExpectOutputToContain('123456789012')
        ->assertSuccessful();
});

it('lists the checks on the admin screen and runs one on request', function () {
    actingAsAdmin();

    $this->post(route('admin.donation.integrity.run'))->assertRedirect(route('admin.donation.integrity'))->assertSessionHas('success');

    $check = DonationIntegrityCheck::latest('id')->first();
    expect($check->trigger)->toBe('manual')->and($check->details['rendered_page']['status'])->toBe('ok');

    $this->get(route('admin.donation.integrity'))->assertOk()->assertSee('••••9012')->assertDontSee('123456789012');
});

it('warns on the donation screens while the latest check is a mismatch', function () {
    actingAsAdmin();
    setModuleSettings('donation', ['upi_id' => 'thief@evil']);
    $this->artisan('donation:check-payment-details');

    $this->get(route('admin.donation.integrity'))->assertSee('Payment details differ from the approved values');
});

it('emails how many donations are waiting, when there are any', function () {
    setModuleSettings('donation', ['admin_notify_email' => 'accounts@example.com']);

    $this->artisan('donation:pending-digest')->assertSuccessful();
    Mail::assertNothingSent();

    storedDonation();
    $this->artisan('donation:pending-digest')->assertSuccessful();
    Mail::assertSent(PendingDigestMail::class, fn (PendingDigestMail $mail) => $mail->pendingCount === 1 && $mail->hasTo('accounts@example.com'));
});
