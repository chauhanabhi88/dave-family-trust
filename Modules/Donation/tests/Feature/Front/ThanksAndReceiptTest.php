<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

require_once __DIR__.'/../../support.php';

beforeEach(fn () => approvedPaymentDetails());

it('thanks the donor with the reference and a masked email', function () {
    $donation = storedDonation(['donor_name' => 'Ramesh Patel', 'donor_email' => 'ramesh@example.com']);

    $response = $this->get(URL::signedRoute('donation.thanks', $donation))
        ->assertOk()
        ->assertSee('Thank you, Ramesh.')
        ->assertSee($donation->reference)
        ->assertSee('ra****@example.com')
        ->assertDontSee('ramesh@example.com');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer');
});

it('needs the signed link for the thank-you page and the receipt', function () {
    $donation = storedDonation(state: 'verified');

    $this->get('/donation/thank-you/'.$donation->uuid)->assertForbidden();
    $this->get('/donation/receipt/'.$donation->uuid)->assertForbidden();
});

it('hands out the receipt of a verified donation only', function () {
    $verified = storedDonation(state: 'verified');

    $response = $this->get(URL::signedRoute('donation.receipt', $verified))->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('attachment')
        ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer');
    Storage::disk('local')->assertExists($verified->fresh()->receipt_file);

    $pending = storedDonation();
    $this->get(URL::signedRoute('donation.receipt', $pending))->assertNotFound();

    $verified->update(['status' => config('donation.status.refunded')]);
    $this->get(URL::signedRoute('donation.receipt', $verified))->assertNotFound();
});
