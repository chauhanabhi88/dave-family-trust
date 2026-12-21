<?php

namespace Modules\Donation\Emails;

use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;

/**
 * Sent at once (never queued). Values in it are already masked.
 */
class IntegrityAlertMail extends Mailable
{
    /**
     * @param  array<string, array{status: string, expected: string, found: string}>  $failures
     */
    public function __construct(
        public array $failures,
        public string $trigger,
        public ?string $adminName,
        public CarbonInterface $checkedAt,
        public bool $isReminder = false,
    ) {}

    public function build(): static
    {
        return $this->subject(trans('donation::integrity.mail.'.($this->isReminder ? 'reminder_subject' : 'alert_subject')))
            ->view('donation::emails.integrity-alert');
    }
}
