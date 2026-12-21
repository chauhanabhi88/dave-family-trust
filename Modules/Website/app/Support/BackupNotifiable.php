<?php

namespace Modules\Website\Support;

use Spatie\Backup\Notifications\Notifiable;
use Throwable;

/**
 * Who hears about a failed or missing backup (04 §7): the developer addresses from `.env` and
 * the Trust's admin address from Settings > Mail.
 */
class BackupNotifiable extends Notifiable
{
    /**
     * @return string|array<int, string>
     */
    public function routeNotificationForMail(): string|array
    {
        $recipients = (array) config('backup.developer_emails', []);

        try {
            $recipients[] = (string) settings('mail', 'recipient_admin_email');
        } catch (Throwable) {
            // A backup often fails because the database is down; the .env addresses still work.
        }

        $recipients = array_values(array_unique(array_filter(
            array_map('trim', $recipients),
            fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        )));

        return $recipients ?: parent::routeNotificationForMail();
    }
}
