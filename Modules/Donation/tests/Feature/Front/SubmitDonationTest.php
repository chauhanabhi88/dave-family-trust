<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Emails\DonationMail;
use Modules\Donation\Models\Donation;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    Mail::fake();
    setModuleSettings('donation', ['admin_notify_email' => 'accounts@example.com']);
});

it('stores a submission as awaiting verification, with the screenshot kept private', function () {
    $response = $this->post(route('donation.store'), donationPayload());

    $donation = Donation::sole();
    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('/donation/thank-you/'.$donation->uuid)->toContain('signature=')
        ->and($donation->status)->toBe(config('donation.status.pending'))
        ->and($donation->reference)->toStartWith('DN-')
        ->and((float) $donation->amount)->toBe(1001.0)
        ->and($donation->donor_phone)->toBe('9825012345')
        ->and($donation->receipt_no)->toBeNull()
        ->and($donation->upi_reference)->toBeNull()
        ->and($donation->screenshot_hash)->toHaveLength(64);

    Storage::disk('local')->assertExists($donation->screenshot_path);
    Storage::disk('public')->assertMissing($donation->screenshot_path);
});

it('emails the donor and the admin, and no receipt', function () {
    $this->post(route('donation.store'), donationPayload());

    Mail::assertQueued(DonationMail::class, fn (DonationMail $mail) => $mail->slug === 'donation-submitted' && $mail->recipients === 'ramesh@example.com');
    Mail::assertQueued(DonationMail::class, fn (DonationMail $mail) => $mail->slug === 'donation-submitted-admin' && $mail->recipients === 'accounts@example.com');
    Mail::assertQueuedCount(2);
});

it('remembers the member who was logged in', function () {
    $member = actingAsMember();

    $this->post(route('donation.store'), donationPayload())->assertSessionHasNoErrors();

    expect(Donation::sole()->customer_id)->toBe($member->id);
});

it('refuses a bad submission', function (array $change, string $field) {
    $this->post(route('donation.store'), donationPayload($change))->assertSessionHasErrors($field);

    expect(Donation::count())->toBe(0);
})->with([
    'no screenshot' => [['screenshot' => null], 'screenshot'],
    'a PDF' => [fn () => ['screenshot' => UploadedFile::fake()->create('statement.pdf', 20, 'application/pdf')], 'screenshot'],
    'a tiny image' => [fn () => ['screenshot' => UploadedFile::fake()->image('dot.png', 20, 20)], 'screenshot'],
    'a bad mobile' => [['donor_phone' => 'call me'], 'donor_phone'],
    'a bad email' => [['donor_email' => 'not-an-email'], 'donor_email'],
    'too much' => [['amount' => '900000'], 'amount'],
    'an unknown method' => [['payment_method' => '9'], 'payment_method'],
    'a future date' => [fn () => ['payment_date' => now('Asia/Kolkata')->addDays(2)->format('Y-m-d')], 'payment_date'],
    'an old date' => [fn () => ['payment_date' => now('Asia/Kolkata')->subDays(91)->format('Y-m-d')], 'payment_date'],
]);

it('says what the minimum is', function () {
    $this->post(route('donation.store'), donationPayload(['amount' => '499']))
        ->assertSessionHasErrors(['amount' => 'Minimum donation is ₹500']);
});

it('silently drops a submission that fills the hidden field', function () {
    $this->post(route('donation.store'), donationPayload(['website_url' => 'http://spam.example']))
        ->assertRedirect(route('donation.index'))
        ->assertSessionHasNoErrors();

    expect(Donation::count())->toBe(0);
    Mail::assertNothingQueued();
});

it('rejects a submission without the form timestamp', function () {
    $this->post(route('donation.store'), donationPayload(['form_ts' => null]))->assertSessionHasErrors('website_url');

    expect(Donation::count())->toBe(0);
});

it('checks the captcha when it is enabled', function () {
    setModuleSettings('core', ['captcha_enabled' => config('core.enabled')]);

    $this->post(route('donation.store'), donationPayload())->assertSessionHasErrors('captcha');

    expect(Donation::count())->toBe(0);
});

it('allows five submissions in ten minutes', function () {
    foreach (range(1, 5) as $i) {
        $this->post(route('donation.store'), donationPayload(['screenshot' => UploadedFile::fake()->image("p{$i}.png", 300 + $i * 10, 600)]));
    }

    $this->post(route('donation.store'), donationPayload())->assertTooManyRequests();
    expect(Donation::count())->toBe(5);
});
