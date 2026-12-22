<?php

use Modules\Cron\Models\Cron;
use Modules\Cron\Models\CronSchedule;

// The run history only has rows on a server where the scheduler runs, and both screens that
// list it failed as soon as one existed.
beforeEach(function () {
    actingAsAdmin();

    $this->cron = Cron::firstOrCreate(['command' => 'queue:work --stop-when-empty'], [
        'title' => 'Queue worker',
        'cron_expression' => '* * * * *',
        'status' => config('core.enabled'),
    ]);

    CronSchedule::forceCreate([
        'cron_id' => $this->cron->id,
        'title' => 'Queue worker has run',
        'command' => $this->cron->command,
        'status' => config('cron.cron_schedule_status_success'),
        'execute_date' => now(),
        'finished_date' => now(),
    ]);
});

it('lists the run history of all scheduled jobs', function () {
    $this->get(route('admin.schedule.index'))->assertOk()->assertSee('select-item', false);
});

it('shows one job with its run history', function () {
    $this->get(route('admin.cron.edit', $this->cron->id))
        ->assertOk()
        ->assertSee('data-field="execute_date"', false)
        ->assertSee('select-item', false);
});
