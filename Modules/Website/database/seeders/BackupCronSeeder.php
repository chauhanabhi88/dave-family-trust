<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cron\Models\Cron;

/**
 * Scheduler rows for the daily database backup (04 §7). Only the first run writes a row, so a
 * job the Trust has switched off (a host without mysqldump) stays off after a re-seed.
 */
class BackupCronSeeder extends Seeder
{
    public function run(): void
    {
        $jobs = [
            'backup:run --only-db' => ['Daily database backup', 'Dumps the database into storage/app/backups.', '0 2 * * *'],
            'backup:clean' => ['Prune old backups', 'Keeps 7 daily, 4 weekly and 3 monthly backups.', '0 3 * * *'],
            'backup:monitor' => ['Backup health check', 'Emails a warning when the newest backup is more than a day old.', '0 9 * * *'],
        ];

        foreach ($jobs as $command => [$title, $description, $expression]) {
            Cron::firstOrCreate(['command' => $command], [
                'title' => $title,
                'description' => $description,
                'cron_expression' => $expression,
                'status' => config('core.enabled'),
            ]);
        }
    }
}
