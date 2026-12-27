<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\Models\Donation;
use Modules\Donation\Models\DonorStory;

/**
 * Put approved UPI and bank details in place: settings, the QR file and the matching pins.
 * Fakes both disks.
 *
 * @param  array<string, mixed>  $settings
 */
function approvedPaymentDetails(array $settings = [], bool $pin = true): void
{
    Storage::fake('public');
    Storage::fake('local');
    Storage::disk('public')->put('settings/donation/qr.png', 'approved-qr-bytes');

    $values = [
        'upi_id' => 'trust@okbank',
        'upi_payee_name' => 'Shree Community Trust',
        'upi_qr_image' => 'settings/donation/qr.png',
        'show_upi_link' => 1,
        'bank_account_name' => 'Shree Community Trust',
        'bank_account_number' => '123456789012',
        'bank_ifsc' => 'HDFC0001234',
        'bank_name' => 'HDFC Bank',
        'show_bank_details' => 1,
    ];
    setModuleSettings('donation', array_merge($values, $settings));

    config(['donation.integrity.pins' => $pin ? [
        'upi_id' => $values['upi_id'],
        'upi_payee_name' => $values['upi_payee_name'],
        'bank_account_number' => $values['bank_account_number'],
        'bank_ifsc' => $values['bank_ifsc'],
        'bank_account_name' => $values['bank_account_name'],
        'upi_qr' => hash('sha256', 'approved-qr-bytes'),
    ] : array_fill_keys(['upi_id', 'upi_payee_name', 'bank_account_number', 'bank_ifsc', 'bank_account_name', 'upi_qr'], null)]);
    config(['donation.integrity.alert_emails' => 'alerts@example.com']);
}

/**
 * A valid submission of the public donation form.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function donationPayload(array $overrides = []): array
{
    return array_merge([
        'amount' => '1001',
        'donor_name' => 'Ramesh Patel',
        'donor_email' => 'ramesh@example.com',
        'donor_phone' => '98250 12345',
        'donor_address' => '11, Prabhu Residency, Raiya Road, Rajkot',
        'payment_method' => '1',
        'payment_date' => now('Asia/Kolkata')->format('Y-m-d'),
        'screenshot' => UploadedFile::fake()->image('payment.png', 400, 700),
        'website_url' => '',
        'form_ts' => encrypt(now()->subSeconds(30)->getTimestamp()),
    ], $overrides);
}

/**
 * A donation whose screenshot exists on the (faked) private disk.
 *
 * @param  array<string, mixed>  $attributes
 */
function storedDonation(array $attributes = [], string $state = 'pending'): Donation
{
    $factory = Donation::factory();
    $factory = match ($state) {
        'verified' => $factory->verified(),
        'rejected' => $factory->rejected(),
        default => $factory,
    };
    $donation = $factory->create($attributes);
    Storage::disk('local')->put($donation->screenshot_path, 'screenshot-bytes');

    return $donation;
}

function publishedStory(array $attributes = []): DonorStory
{
    return DonorStory::factory()->create($attributes);
}
