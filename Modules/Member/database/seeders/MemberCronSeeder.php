<?php

namespace Modules\Member\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cron\Models\Cron;

/**
 * Scheduler rows for the pending-photo clean-up and for sending queued mail (member and contact
 * emails wait in the database queue until a worker takes them). Seeded rather than created in the
 * Cron admin screen, which rewrites PHP source files.
 */
class MemberCronSeeder extends Seeder
{
    public function run(): void
    {
        Cron::updateOrCreate(['command' => 'member:prune-pending-files'], [
            'title' => 'Prune pending member photos',
            'description' => 'Deletes photos left behind by member change requests that are no longer pending.',
            'cron_expression' => '30 2 * * *',
            'status' => config('core.enabled'),
        ]);

        // First run only, so a schedule the Trust has changed is left alone.
        Cron::firstOrCreate(['command' => 'queue:work --stop-when-empty --max-time=50'], [
            'title' => 'Send queued mail',
            'description' => 'Processes the database queue, then exits.',
            'cron_expression' => '* * * * *',
            'status' => config('core.enabled'),
        ]);
    }
}
