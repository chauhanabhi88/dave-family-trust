<?php

namespace Modules\Contact\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Contact\Models\Contact;
use Modules\Mail\Support\TemplatedMail;

class SuggestionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(protected Contact $suggestion) {}

    /**
     * Build the message from the `suggestion-received` template.
     */
    public function build(): static
    {
        return TemplatedMail::apply($this, 'suggestion-received', (string) settings('mail', 'recipient_admin_email'), [
            'name' => $this->suggestion->name,
            'email' => $this->suggestion->email,
            'message' => $this->suggestion->content,
        ]);
    }
}
