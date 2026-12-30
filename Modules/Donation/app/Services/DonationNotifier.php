<?php

namespace Modules\Donation\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Modules\Donation\Emails\DonationMail;
use Modules\Donation\Models\Donation;
use Modules\Donation\Support\DonationSettings;
use Throwable;

/**
 * The donation emails. A mail problem is logged and never undoes what was already saved.
 */
class DonationNotifier
{
    public function submitted(Donation $donation): void
    {
        $this->queue('donation-submitted', (string) $donation->donor_email, $this->params($donation) + [
            'payment_date' => $donation->payment_date->format('d M Y'),
            'verification_note' => DonationSettings::string('verification_note'),
        ]);

        $this->queue('donation-submitted-admin', $this->adminEmail(), $this->params($donation) + [
            'review_url' => route('admin.donation.view', updateUrlParams([$donation->id])),
        ]);
    }

    public function rejected(Donation $donation): void
    {
        $this->queue('donation-rejected', (string) $donation->donor_email, $this->params($donation) + [
            'reason' => (string) $donation->rejection_reason,
            'contact_url' => Route::has('contact.index') ? route('contact.index', updateUrlParams()) : url('/'),
        ]);
    }

    /**
     * Sent from the receipt job, which needs to know that it left: errors are not caught here.
     */
    public function receipt(Donation $donation): void
    {
        Mail::send(new DonationMail(
            'donation-receipt',
            (string) $donation->donor_email,
            $this->params($donation) + [
                'receipt_no' => (string) $donation->receipt_no,
                'date' => $donation->verified_at->timezone(config('donation.timezone'))->format('d M Y'),
                'amount_words' => amount_in_words_inr((float) $donation->amount),
                'receipt_url' => URL::temporarySignedRoute('donation.receipt', now()->addDays((int) config('donation.signed_url_days')), $donation),
            ],
            $donation->receipt_file,
            str_replace('/', '-', (string) $donation->receipt_no).'.pdf',
        ));
    }

    public function adminEmail(): string
    {
        return DonationSettings::string('admin_notify_email') ?: (string) settings('mail', 'recipient_admin_email');
    }

    /**
     * @return array<string, string>
     */
    private function params(Donation $donation): array
    {
        return [
            'donor_name' => (string) $donation->donor_name,
            'amount' => format_inr((float) $donation->amount),
            'reference' => (string) $donation->reference,
            'payment_method' => $donation->payment_method_label,
            // The transaction ID is typed by the admin at verification.
            'upi_reference' => $donation->upi_reference ?: trans('donation::donation.mail.reference_pending'),
        ];
    }

    /**
     * @param  array<string, string>  $params
     */
    private function queue(string $slug, string $recipients, array $params): void
    {
        if ($recipients === '') {
            Log::warning('Donation mail has no recipient.', ['slug' => $slug]);

            return;
        }

        try {
            Mail::queue(new DonationMail($slug, $recipients, $params));
        } catch (Throwable $e) {
            Log::error('Donation mail could not be queued.', ['slug' => $slug, 'error' => $e->getMessage()]);
        }
    }
}
