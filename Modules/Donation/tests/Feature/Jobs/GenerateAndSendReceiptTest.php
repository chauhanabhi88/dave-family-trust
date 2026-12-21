<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Emails\DonationMail;
use Modules\Donation\Jobs\GenerateAndSendReceipt;
use Modules\Donation\Services\ReceiptPdf;
use Modules\Mail\Database\Seeders\TrustMailTemplateSeeder;
use Modules\Mail\Models\MailTemplate;

require_once __DIR__.'/../../support.php';

beforeEach(fn () => approvedPaymentDetails());

it('makes the PDF once on the private disk and emails it', function () {
    Mail::fake();
    $donation = storedDonation(state: 'verified');

    GenerateAndSendReceipt::dispatchSync($donation->id);
    $donation->refresh();

    $pdf = Storage::disk('local')->get($donation->receipt_file);
    expect($pdf)->toStartWith('%PDF')
        ->and($donation->receipt_email_count)->toBe(1)
        ->and($donation->receipt_file)->toStartWith('donation/receipts/');
    Storage::disk('public')->assertMissing($donation->receipt_file);

    Storage::disk('local')->put($donation->receipt_file, 'kept');
    GenerateAndSendReceipt::dispatchSync($donation->id);

    expect(Storage::disk('local')->get($donation->receipt_file))->toBe('kept')
        ->and($donation->fresh()->receipt_email_count)->toBe(2);
    Mail::assertSent(DonationMail::class, 2);
});

it('really attaches the PDF', function () {
    config(['mail.default' => 'array']);
    MailTemplate::query()->delete();
    $this->seed(TrustMailTemplateSeeder::class);
    $donation = storedDonation(state: 'verified');

    GenerateAndSendReceipt::dispatchSync($donation->id);

    $message = app('mailer')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
    expect($message->getAttachments())->toHaveCount(1)
        ->and($message->getHtmlBody())->toContain($donation->fresh()->receipt_no);
});

it('prints what the receipt must carry', function () {
    setModuleSettings('donation', ['trust_registration_no' => 'E-1234', 'receipt_signatory' => 'Trustee Name']);
    $donation = storedDonation(['amount' => 100000, 'upi_reference' => '555555555555'], 'verified');

    $html = view('donation::pdf.receipt', app(ReceiptPdf::class)->data($donation))->render();

    expect($html)->toContain($donation->receipt_no)->toContain('₹1,00,000.00')->toContain('One Lakh')
        ->toContain('555555555555')->toContain('E-1234')->toContain('Trustee Name')->not->toContain('PAN:');
});

it('sends nothing for a donation that is not verified', function () {
    Mail::fake();
    $donation = storedDonation();

    GenerateAndSendReceipt::dispatchSync($donation->id);

    Mail::assertNothingSent();
    expect($donation->fresh()->receipt_file)->toBeNull();
});

it('queues a resend from the donation screen', function () {
    Queue::fake();
    actingAsAdmin();
    $donation = storedDonation(state: 'verified');

    $this->post(route('admin.donation.resend_receipt', $donation->id))->assertSessionHas('success');

    Queue::assertPushed(GenerateAndSendReceipt::class, fn (GenerateAndSendReceipt $job) => $job->donationId === $donation->id);
});
