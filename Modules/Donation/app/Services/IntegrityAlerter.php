<?php

namespace Modules\Donation\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Donation\Emails\DetailsChangedMail;
use Modules\Donation\Emails\IntegrityAlertMail;
use Modules\Donation\Emails\IntegrityResolvedMail;
use Modules\Donation\Models\DonationIntegrityCheck;
use Modules\Mail\Support\TemplatedMail;
use Throwable;

/**
 * Logs checks and sends the security mails. They are code-owned and sent at once, not queued,
 * so neither an edited mail template nor a stuck queue can silence them.
 */
class IntegrityAlerter
{
    public function record(IntegrityReport $report, string $trigger, ?string $adminName = null): void
    {
        try {
            Cache::lock('donation.integrity.record', 30)->block(5, fn () => $this->write($report, $trigger, $adminName));
        } catch (Throwable $e) {
            // Logging must never take the donation page down.
            Log::error('The payment-details check could not be recorded.', ['error' => $e->getMessage()]);
        }
    }

    /**
     * @param  array<string, array{old: string, new: string}>  $changes  masked values
     */
    public function detailsChanged(array $changes, ?string $adminName): void
    {
        $this->send(new DetailsChangedMail($changes, $adminName ?? trans('donation::integrity.unknown_admin'), now()));
    }

    /**
     * @return list<string>
     */
    public function recipients(): array
    {
        $list = implode(',', [
            (string) config('donation.integrity.alert_emails'),
            (string) settings('mail', 'recipient_admin_email'),
        ]);

        return array_values(array_unique(array_filter(
            TemplatedMail::addresses($list),
            fn (string $address) => filter_var($address, FILTER_VALIDATE_EMAIL) !== false
        )));
    }

    private function write(IntegrityReport $report, string $trigger, ?string $adminName): void
    {
        $last = DonationIntegrityCheck::query()->latest('id')->first();
        $alerted = DonationIntegrityCheck::query()->whereNotNull('alerted_at')->latest('id')->first();
        $action = $this->dueAlert($report, $trigger, $alerted);

        // Page views are frequent: they are logged only when something is different.
        if ($trigger === 'page' && $action === null && $last
            && $last->result === $report->result && $last->fingerprint === $report->fingerprint) {
            return;
        }

        $check = DonationIntegrityCheck::create([
            'checked_at' => now(),
            'trigger' => $trigger,
            'result' => $report->result,
            'fingerprint' => $report->fingerprint,
            'details' => $report->items,
            'alerted_at' => $action === null ? null : now(),
        ]);

        if ($action === null) {
            return;
        }

        $deliver = function () use ($action, $report, $trigger, $adminName, $check) {
            $mail = $action === 'resolved'
                ? new IntegrityResolvedMail(now())
                : new IntegrityAlertMail($report->failures(), $trigger, $adminName, now(), $action === 'reminder');

            // Not delivered: try again at the next check.
            if (! $this->send($mail)) {
                $check->update(['alerted_at' => null]);
            }
        };

        // A visitor should not wait for the mail server.
        $trigger === 'page' ? defer($deliver)->always() : $deliver();
    }

    private function dueAlert(IntegrityReport $report, string $trigger, ?DonationIntegrityCheck $alerted): ?string
    {
        $wasMismatch = $alerted?->result === DonationIntegrityCheck::MISMATCH;

        if ($report->result === DonationIntegrityCheck::MISMATCH) {
            $repeatAfter = now()->subHours(config('donation.integrity.repeat_hours'));

            return ! $wasMismatch || $alerted->alerted_at->lte($repeatAfter) ? 'alert' : null;
        }

        if ($wasMismatch) {
            return 'resolved';
        }

        // Unpinned details on the live site: a reminder once a day.
        $reminderDue = ! $alerted || $alerted->result !== DonationIntegrityCheck::WARNING || $alerted->alerted_at->lte(now()->subDay());

        return $report->result === DonationIntegrityCheck::WARNING && $trigger === 'cron' && app()->isProduction() && $reminderDue
            ? 'reminder'
            : null;
    }

    private function send(object $mail): bool
    {
        $recipients = $this->recipients();
        if ($recipients === []) {
            Log::critical('A donation payment-details alert has nobody to go to: set DONATION_INTEGRITY_ALERT_EMAILS.');

            return false;
        }

        try {
            Mail::to($recipients)->send($mail);

            return true;
        } catch (Throwable $e) {
            Log::critical('A donation payment-details alert could not be sent.', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
