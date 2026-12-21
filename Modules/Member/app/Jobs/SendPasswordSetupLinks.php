<?php

namespace Modules\Member\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Password;

/**
 * Mails members added by the Trust a link to set their password. Queued so that an import of
 * many members does not hold up the screen.
 */
class SendPasswordSetupLinks implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $emails
     */
    public function __construct(public array $emails) {}

    public function handle(): void
    {
        foreach ($this->emails as $email) {
            try {
                Password::broker('customers')->sendResetLink(['email' => $email]);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
