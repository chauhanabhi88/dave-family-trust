<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Modules\Donation\Emails\DonationMail;
use Modules\Donation\Models\Donation;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    Mail::fake();
    $this->admin = actingAsAdmin();
});

function verifyDonation(Donation $donation, string $utr = '412345678901', array $extra = [])
{
    return test()->post(route('admin.donation.verify', $donation->id), ['upi_reference' => $utr] + $extra);
}

it('verifies, numbers and emails the receipt', function () {
    $donation = storedDonation(['payment_date' => '2026-05-10', 'amount' => 5000]);

    verifyDonation($donation)->assertRedirect(route('admin.donation.view', $donation->id))->assertSessionHas('success');

    $donation->refresh();
    expect($donation->status)->toBe(config('donation.status.verified'))
        ->and($donation->receipt_no)->toBe('TRUST/2026-27/00001')
        ->and($donation->upi_reference)->toBe('412345678901')
        ->and($donation->verified_by)->toBe($this->admin->id)
        ->and($donation->receipt_email_count)->toBe(1)
        ->and($donation->receipt_emailed_at)->not->toBeNull();

    Mail::assertSent(DonationMail::class, fn (DonationMail $mail) => $mail->slug === 'donation-receipt'
        && $mail->receiptPath === $donation->receipt_file
        && $mail->params['receipt_no'] === 'TRUST/2026-27/00001'
        && str_contains($mail->params['receipt_url'], 'signature='));
});

it('issues one receipt however often verify is pressed', function () {
    $donation = storedDonation();

    verifyDonation($donation);
    $number = $donation->fresh()->receipt_no;
    verifyDonation($donation, '999999999999')->assertSessionHas('error');

    expect($donation->fresh()->receipt_no)->toBe($number)->and($donation->fresh()->upi_reference)->toBe('412345678901');
    Mail::assertSent(DonationMail::class, 1);
});

it('needs a transaction ID typed from the statement', function (string $utr) {
    $donation = storedDonation();

    verifyDonation($donation, $utr)->assertSessionHasErrors('upi_reference');

    expect($donation->fresh()->isPending())->toBeTrue();
})->with(['empty' => '', 'too short' => '123', 'with symbols' => 'UTR#1234567']);

it('refuses a transaction ID already used, however it is spaced', function (string $state) {
    $other = storedDonation(state: 'verified');
    $other->update(['status' => config('donation.status.'.$state)]);
    $donation = storedDonation();
    $typed = implode(' ', str_split(strtolower($other->upi_reference), 4));

    verifyDonation($donation, $typed)->assertSessionHasErrors(['upi_reference' => "This transaction ID is already on donation {$other->reference}."]);

    expect($donation->fresh()->isPending())->toBeTrue()->and($donation->fresh()->receipt_no)->toBeNull();
})->with(['verified', 'refunded']);

it('accepts the transaction ID of a rejected donation', function () {
    storedDonation(['upi_reference' => '412345678901', 'upi_reference_normalized' => '412345678901'], 'rejected');
    $donation = storedDonation();

    verifyDonation($donation)->assertSessionHasNoErrors();

    expect($donation->fresh()->isVerified())->toBeTrue();
});

it('numbers each financial year from one, by payment date', function () {
    $march = storedDonation(['payment_date' => '2027-03-31']);
    $april = storedDonation(['payment_date' => '2027-04-01']);
    $march2 = storedDonation(['payment_date' => '2027-03-01']);

    verifyDonation($march, '100000000001');
    verifyDonation($april, '100000000002');
    verifyDonation($march2, '100000000003');

    expect($march->fresh()->receipt_no)->toBe('TRUST/2026-27/00001')
        ->and($april->fresh()->receipt_no)->toBe('TRUST/2027-28/00001')
        ->and($march2->fresh()->receipt_no)->toBe('TRUST/2026-27/00002');
});

it('empties the cached wall and dashboard figures', function () {
    Cache::put('donation.wall', collect(), 600);
    Cache::put('dashboard.donations', [], 600);

    verifyDonation(storedDonation());

    expect(Cache::has('donation.wall'))->toBeFalse()->and(Cache::has('dashboard.donations'))->toBeFalse();
});

it('locks a verified donation', function () {
    $donation = storedDonation(state: 'verified');

    expect(fn () => $donation->update(['amount' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $donation->delete())->toThrow(LogicException::class)
        ->and(Donation::count())->toBe(1);
});

it('shows the screenshot and the verify form on a waiting donation', function () {
    $donation = storedDonation();

    $this->get(route('admin.donation.view', $donation->id))
        ->assertOk()
        ->assertSee($donation->reference)
        ->assertSee(route('admin.donation.screenshot', $donation->id))
        ->assertSee('name="upi_reference"', false)
        ->assertDontSee('name="publish_story"', false);
});
