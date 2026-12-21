<?php

namespace Modules\Donation\Emails;

use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;

/**
 * Makes every change of the payment details visible, a legitimate one too.
 */
class DetailsChangedMail extends Mailable
{
    /**
     * @param  array<string, array{old: string, new: string}>  $changes  masked values
     */
    public function __construct(public array $changes, public string $adminName, public CarbonInterface $changedAt) {}

    public function build(): static
    {
        return $this->subject(trans('donation::integrity.mail.changed_subject', ['admin' => $this->adminName]))
            ->view('donation::emails.details-changed');
    }
}
