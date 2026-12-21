<?php

namespace Modules\Member\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Mail\Support\TemplatedMail;

/**
 * One member workflow email, built from its mail template when it is sent.
 */
class MemberMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string>  $params
     */
    public function __construct(
        public string $slug,
        public string $recipients,
        public array $params,
    ) {}

    public function build(): static
    {
        return TemplatedMail::apply($this, $this->slug, $this->recipients, $this->params);
    }
}
