<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Emails\DetailsChangedMail;
use Modules\Donation\Emails\IntegrityAlertMail;
use Modules\Donation\Models\DonationIntegrityCheck;
use Modules\Settings\Models\Settings;

require_once __DIR__.'/../../support.php';

beforeEach(function () {
    approvedPaymentDetails();
    Mail::fake();
    $this->admin = actingAsAdmin();
});

it('checks and tells the alert addresses when payment details are changed in Settings', function () {
    $values = json_decode(Settings::where('name', 'donation')->value('value'), true);

    $this->post(route('admin.settings.save'), ['db' => ['donation' => array_merge($values, ['upi_id' => 'thief@evil'])], 'last_module' => 'donation'])
        ->assertSessionHas('success');

    expect(DonationIntegrityCheck::latest('id')->first()->trigger)->toBe('settings_saved');
    Mail::assertSent(IntegrityAlertMail::class, 1);
    Mail::assertSent(DetailsChangedMail::class, function (DetailsChangedMail $mail) {
        $html = $mail->render();

        return $mail->adminName === $this->admin->name && array_keys($mail->changes) === ['upi_id'] && ! str_contains($html, 'thief@evil');
    });
});

it('says nothing about other donation settings', function () {
    $values = json_decode(Settings::where('name', 'donation')->value('value'), true);

    $this->post(route('admin.settings.save'), ['db' => ['donation' => array_merge($values, ['min_amount' => 100])], 'last_module' => 'donation']);

    Mail::assertNothingSent();
    expect(DonationIntegrityCheck::latest('id')->first()->result)->toBe(DonationIntegrityCheck::OK);
});

it('keeps an uploaded QR exactly as it was, and notices it', function () {
    $file = UploadedFile::fake()->image('new-qr.png', 300, 300);
    $bytes = $file->getContent();
    $values = json_decode(Settings::where('name', 'donation')->value('value'), true);

    $this->post(route('admin.settings.save'), [
        'db' => ['donation' => $values], 'db_file' => ['donation' => ['upi_qr_image' => $file]], 'last_module' => 'donation',
    ])->assertSessionHas('success');

    $stored = json_decode(Settings::where('name', 'donation')->value('value'), true)['upi_qr_image'];
    expect(Storage::disk('public')->get($stored))->toBe($bytes);
    Mail::assertSent(DetailsChangedMail::class, 1);
    Mail::assertSent(IntegrityAlertMail::class, 1);
});

it('offers the donation tab in Settings', function () {
    $html = $this->get(route('admin.settings.getModuleSetting', ['module' => 'Donation']))->assertOk()->json('content.html');

    expect($html)->toContain('db[donation][upi_id]')->toContain('db_file[donation][upi_qr_image]')->toContain('db[donation][receipt_prefix]');
});
