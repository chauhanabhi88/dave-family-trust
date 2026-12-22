<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Modules\Cron\Models\Cron;
use Modules\Cron\Models\CronSchedule;
use Modules\User\Database\Seeders\UserDatabaseSeeder;
use Modules\User\Models\User;

beforeEach(function () {
    Process::fake();
    Storage::fake('backups');

    // Its own public folder, so the result does not depend on this machine's build or dev server.
    $this->publicPath = storage_path('framework/testing/golive-'.uniqid());
    File::ensureDirectoryExists($this->publicPath.'/build');
    File::put($this->publicPath.'/build/manifest.json', '{}');
    app()->usePublicPath($this->publicPath);
    Vite::useHotFile($this->publicPath.'/hot');
    config(['filesystems.links' => [$this->publicPath => $this->publicPath]]);
});

afterEach(function () {
    File::deleteDirectory($this->publicPath);
});

function readyServer(): void
{
    app()->detectEnvironment(fn () => 'production');

    config([
        'app.debug' => false,
        'app.url' => 'https://trust.example.org',
        'session.secure' => true,
        'core.encrypt.password' => 'a-random-password',
        'core.encrypt.iv' => '1234567890123456',
        'mail.default' => 'smtp',
        'donation.integrity.pins.upi_id' => 'pinned-upi@bank',
        'donation.integrity.pins.upi_qr' => str_repeat('a', 64),
        'donation.integrity.fail_closed' => true,
        'donation.integrity.alert_emails' => 'alerts@example.org',
        'backup.notifications.mail.to' => ['developer@example.org'],
    ]);

    $cron = Cron::firstOrCreate(['command' => 'queue:work'], ['title' => 'Queue', 'cron_expression' => '* * * * *', 'status' => config('core.enabled')]);

    CronSchedule::forceCreate([
        'cron_id' => $cron->id,
        'title' => 'Queue',
        'command' => 'queue:work',
        'status' => config('cron.cron_schedule_status_success'),
        'execute_date' => now(),
    ]);
    Storage::disk('backups')->put('trust/latest.zip', 'x');
}

it('passes on a server that is set up, without printing pinned values', function () {
    readyServer();

    $exitCode = Artisan::call('website:golive-check');
    $output = Artisan::output();

    expect($output)->toContain('0 to fix')
        ->not->toContain('pinned-upi@bank')
        ->not->toContain('a-random-password')
        ->and($exitCode)->toBe(0);
});

it('fails and says what to do on a development setup', function () {
    config(['app.debug' => true, 'donation.integrity.pins.upi_id' => null]);
    File::put($this->publicPath.'/hot', 'http://localhost:5173');

    $exitCode = Artisan::call('website:golive-check');
    $output = Artisan::output();

    expect($exitCode)->toBe(1)
        ->and($output)->toContain('Set APP_ENV=production', 'Set APP_DEBUG=false', 'Delete public/hot', 'Payment details pinned', 'Add the schedule:run line');
});

it('refuses an administrator who still has the development password', function () {
    readyServer();
    User::factory()->create();
    DB::table('admin')->update(['password' => UserDatabaseSeeder::STOCK_PASSWORD_HASH]);

    $exitCode = Artisan::call('website:golive-check');

    expect($exitCode)->toBe(1)
        ->and(Artisan::output())->toContain('Change that password in Users');
});
