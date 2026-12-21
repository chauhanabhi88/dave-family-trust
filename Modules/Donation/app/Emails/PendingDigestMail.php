<?php

namespace Modules\Donation\Emails;

use Illuminate\Mail\Mailable;

class PendingDigestMail extends Mailable
{
    public function __construct(
        public int $pendingCount,
        public float $pendingAmount,
        public string $reviewUrl,
    ) {}

    public function build(): static
    {
        return $this->subject(trans('donation::donation.mail.digest_subject', ['count' => $this->pendingCount]))
            ->view('donation::emails.pending-digest');
    }
}
