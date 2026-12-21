<?php

namespace Modules\Donation\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Donation\Models\Donation;
use Modules\Donation\Services\DonationNotifier;
use Modules\Donation\Services\ReceiptPdf;

/**
 * Also used to resend: the number and the PDF stay the same.
 */
class GenerateAndSendReceipt implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $donationId) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(ReceiptPdf $pdf, DonationNotifier $notifier): void
    {
        $donation = Donation::find($this->donationId);
        if (! $donation?->isVerified()) {
            return;
        }

        $pdf->ensure($donation);
        $notifier->receipt($donation);

        $donation->update([
            'receipt_emailed_at' => now(),
            'receipt_email_count' => $donation->receipt_email_count + 1,
        ]);
    }
}
