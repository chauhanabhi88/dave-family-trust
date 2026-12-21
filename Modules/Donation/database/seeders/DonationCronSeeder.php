<?php

namespace Modules\Donation\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cron\Models\Cron;

/**
 * Scheduler rows, seeded rather than created in the Cron admin screen (which rewrites PHP source
 * files). The receipts and mails are sent by the queue row the Member module seeds.
 */
class DonationCronSeeder extends Seeder
{
    public function run(): void
    {
        Cron::updateOrCreate(['command' => 'donation:check-payment-details'], [
            'title' => 'Check donation payment details',
            'description' => 'Compares the UPI and bank details with the approved values and alerts on a difference.',
            'cron_expression' => '*/10 * * * *',
            'status' => config('core.enabled'),
        ]);

        // Optional: left switched off, and as the Trust set it on a re-run.
        Cron::firstOrCreate(['command' => 'donation:pending-digest'], [
            'title' => 'Donations awaiting verification (daily email)',
            'description' => 'Emails the admin how many donations are waiting. Switch on if wanted.',
            'cron_expression' => '0 9 * * *',
            'status' => config('core.disabled'),
        ]);
    }
}
