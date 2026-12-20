<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cron\Models\Cron;

/**
 * Scheduler row for the visitor clean-up. Seeded rather than created in the Cron admin screen,
 * which rewrites PHP source files.
 */
class WebsiteCronSeeder extends Seeder
{
    public function run(): void
    {
        Cron::updateOrCreate(['command' => 'website:prune-visitors'], [
            'title' => 'Prune visitor sessions',
            'description' => 'Deletes "visitors online" rows older than 24 hours.',
            'cron_expression' => '0 * * * *',
            'status' => config('core.enabled'),
        ]);
    }
}
