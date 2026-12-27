<?php

namespace Modules\Donation\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Customer\Models\Customer;
use Modules\Donation\Models\Donation;
use Modules\Donation\Services\DonationImages;
use Modules\Donation\Services\DonationNotifier;
use Throwable;

/**
 * Stores a donor's submission as "pending verification". Nothing here issues a receipt.
 */
class SubmitDonation
{
    public function __construct(private DonationImages $images, private DonationNotifier $notifier) {}

    /**
     * @param  array<string, mixed>  $data  validated form values, payment_date as Y-m-d
     */
    public function __invoke(array $data, UploadedFile $screenshot, ?UploadedFile $photo, ?Customer $member = null): Donation
    {
        $uuid = (string) Str::uuid();
        $folder = now()->format('Y/m');
        $yes = (int) config('core.yes');
        $consentName = (int) ($data['consent_show_name'] ?? 0) === $yes;

        // Of the file as uploaded, so the same file is recognised again.
        $hash = hash_file('sha256', $screenshot->getRealPath());
        $stored = [];

        try {
            $stored[] = $screenshotPath = $this->images->storePrivate(
                $screenshot, "donation/screenshots/{$folder}/{$uuid}.jpg", config('donation.screenshot.max_long_edge')
            );

            // Without consent the photo is not kept at all.
            $photoPath = null;
            if ($photo && $consentName) {
                $stored[] = $photoPath = $this->images->storePrivate(
                    $photo, "donation/donor-photos/{$folder}/{$uuid}.jpg", config('donation.donor_photo.private_max')
                );
            }

            $donation = Donation::create([
                'uuid' => $uuid,
                'reference' => config('donation.reference_prefix').strtoupper(substr(str_replace('-', '', $uuid), 0, 8)),
                'donor_name' => $data['donor_name'],
                'donor_email' => $data['donor_email'],
                'donor_phone' => $data['donor_phone'],
                'donor_address' => $data['donor_address'] ?? null,
                'customer_id' => $member?->id,
                'amount' => $data['amount'],
                'payment_method' => (int) $data['payment_method'],
                'payment_date' => $data['payment_date'],
                'screenshot_path' => $screenshotPath,
                'screenshot_hash' => $hash,
                'donor_message' => trim(strip_tags((string) ($data['donor_message'] ?? ''))) ?: null,
                'consent_show_name' => $consentName ? $yes : config('core.no'),
                'consent_show_amount' => $consentName && (int) ($data['consent_show_amount'] ?? 0) === $yes ? $yes : config('core.no'),
                'donor_photo_path' => $photoPath,
                'status' => config('donation.status.pending'),
                'ip_address' => request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            ]);
        } catch (Throwable $e) {
            Storage::disk(DonationImages::PRIVATE_DISK)->delete($stored);

            throw $e;
        }

        $this->notifier->submitted($donation);

        return $donation;
    }
}
