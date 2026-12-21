<?php

namespace Modules\Donation\Emails;

use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;

class IntegrityResolvedMail extends Mailable
{
    public function __construct(public CarbonInterface $checkedAt) {}

    public function build(): static
    {
        return $this->subject(trans('donation::integrity.mail.resolved_subject'))->view('donation::emails.integrity-resolved');
    }
}
