<?php

namespace Modules\Donation\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Modules\Donation\Emails\PendingDigestMail;
use Modules\Donation\Models\Donation;
use Modules\Donation\Services\DonationNotifier;

/**
 * Optional daily reminder of donations waiting for verification. Seeded switched off.
 */
class PendingDigest extends Command
{
    protected $signature = 'donation:pending-digest';

    protected $description = 'Email the admin the number of donations waiting for verification';

    public function handle(DonationNotifier $notifier): int
    {
        $count = Donation::query()->pending()->count();
        $recipient = $notifier->adminEmail();

        if ($count === 0 || $recipient === '') {
            return self::SUCCESS;
        }

        Mail::to(array_map('trim', explode(',', $recipient)))->send(new PendingDigestMail(
            $count,
            (float) Donation::query()->pending()->sum('amount'),
            route('admin.donation.index', updateUrlParams()),
        ));

        $this->line("Digest sent: {$count} waiting.");

        return self::SUCCESS;
    }
}
