<?php

use Illuminate\Console\Scheduling\Schedule;
use Modules\Cron\Models\Cron;
use Modules\Donation\Database\Seeders\DonationCronSeeder;
use Modules\Member\Database\Seeders\MemberCronSeeder;
use Modules\Website\Database\Seeders\BackupCronSeeder;
use Modules\Website\Database\Seeders\WebsiteCronSeeder;

function seedEveryCron(): void
{
    test()->seed([WebsiteCronSeeder::class, BackupCronSeeder::class, MemberCronSeeder::class, DonationCronSeeder::class]);
}

it('seeds each scheduled job once, on the planned timetable', function () {
    seedEveryCron();
    seedEveryCron();

    expect(Cron::orderBy('command')->get(['command', 'cron_expression', 'status'])->map(fn ($cron) => [$cron->command, $cron->cron_expression, (int) $cron->status])->all())->toBe([
        ['backup:clean', '0 3 * * *', 1],
        ['backup:monitor', '0 9 * * *', 1],
        ['backup:run --only-db', '0 2 * * *', 1],
        ['donation:check-payment-details', '*/10 * * * *', 1],
        ['donation:pending-digest', '0 9 * * *', 2],
        ['member:prune-pending-files', '30 2 * * *', 1],
        ['queue:work --stop-when-empty --max-time=50', '* * * * *', 1],
        ['website:prune-visitors', '0 * * * *', 1],
    ]);
});

it('hands the enabled jobs, and only those, to the scheduler', function () {
    seedEveryCron();
    app()->forgetInstance(Schedule::class);

    $scheduled = collect(app(Schedule::class)->events())->map(fn ($event) => (string) $event->command)->implode("\n");

    expect($scheduled)->toContain('backup:run', 'donation:check-payment-details', 'member:prune-pending-files', 'queue:work', 'website:prune-visitors')
        ->not->toContain('donation:pending-digest');
});

it('has a registered command behind every seeded row', function () {
    seedEveryCron();

    $known = array_keys(Artisan::all());

    Cron::pluck('command')->each(fn (string $command) => expect($known)->toContain(strtok($command, ' ')));
});
