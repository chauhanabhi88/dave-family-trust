<?php

use Modules\Website\Support\BackupNotifiable;
use Spatie\Backup\Config\Config;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;

it('keeps backups on a private disk that has no web address', function () {
    expect(config('backup.backup.destination.disks'))->toBe(['backups'])
        ->and(config('filesystems.disks.backups.root'))->toBe(storage_path('app/backups'))
        ->and(config('filesystems.disks.backups'))->not->toHaveKeys(['url', 'serve'])
        ->and(config('backup.monitor_backups.0.disks'))->toBe(['backups']);
});

it('dumps with a single transaction, gzips, and keeps 7 daily, 4 weekly and 3 monthly', function () {
    expect(config('database.connections.mysql.dump.use_single_transaction'))->toBeTrue()
        ->and(config('backup.backup.database_dump_compressor'))->not->toBeNull()
        ->and(config('backup.cleanup.default_strategy'))->toMatchArray([
            'keep_all_backups_for_days' => 7,
            'keep_daily_backups_for_days' => 0,
            'keep_weekly_backups_for_weeks' => 4,
            'keep_monthly_backups_for_months' => 3,
            'keep_yearly_backups_for_years' => 0,
        ]);
});

it('includes only uploads when files are backed up', function () {
    expect(config('backup.backup.source.files.include'))->toBe([storage_path('app/public'), storage_path('app/private')]);
});

it('loads in the backup package and mails failures only', function () {
    expect(app(Config::class)->notifications->mail->to)->not->toBeEmpty()
        ->and(config('backup.notifications.notifications')[BackupHasFailedNotification::class])->toBe(['mail'])
        ->and(config('backup.notifications.notifications')[BackupWasSuccessfulNotification::class])->toBe([]);
});

it('tells the developer and the Trust admin about a failed backup', function () {
    config(['backup.developer_emails' => ['dev@example.org']]);
    setModuleSettings('mail', ['recipient_admin_email' => 'trust@example.org']);

    expect((new BackupNotifiable)->routeNotificationForMail())->toBe(['dev@example.org', 'trust@example.org']);
});

it('falls back to the configured address when neither is set', function () {
    config(['backup.developer_emails' => []]);
    setModuleSettings('mail', ['recipient_admin_email' => '']);

    expect((new BackupNotifiable)->routeNotificationForMail())->toBe(app(Config::class)->notifications->mail->to);
});
