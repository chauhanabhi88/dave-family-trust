<?php

namespace Modules\Donation\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Mail\Support\TemplatedMail;

/**
 * One donation email, built from its mail template when it is sent. A receipt carries the PDF
 * from the private disk.
 */
class DonationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string>  $params
     */
    public function __construct(
        public string $slug,
        public string $recipients,
        public array $params,
        public ?string $receiptPath = null,
        public ?string $receiptName = null,
    ) {}

    public function build(): static
    {
        TemplatedMail::apply($this, $this->slug, $this->recipients, $this->params);

        if ($this->receiptPath !== null) {
            $this->attachFromStorageDisk('local', $this->receiptPath, $this->receiptName, ['mime' => 'application/pdf']);
        }

        return $this;
    }
}
