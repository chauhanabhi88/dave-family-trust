<?php

namespace Modules\Website\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Modules\Core\Services\SimpleCaptcha;
use Modules\Cron\Models\CronSchedule;
use Modules\User\Database\Seeders\UserDatabaseSeeder;
use Modules\User\Models\User;
use Throwable;

/**
 * The go-live checklist (04 §9) as far as a server can check itself. It reports whether a value
 * is right, never the value.
 */
class GoLiveCheck extends Command
{
    private const OK = 'OK';

    private const WARN = 'WARN';

    private const FAIL = 'FAIL';

    protected $signature = 'website:golive-check';

    protected $description = 'Check that this server is ready for the public site';

    /**
     * @var list<array{string, string, string}>
     */
    private array $rows = [];

    public function handle(SimpleCaptcha $captcha): int
    {
        $this->rows = [];

        $this->checkEnvironment();
        $this->checkFiles();
        $this->checkAccounts();
        $this->checkForms($captcha);
        $this->checkDonations();
        $this->checkJobsAndBackups();

        $this->table(['Result', 'Check', 'What to do'], $this->rows);

        $results = array_count_values(array_column($this->rows, 0));
        $failed = $results[self::FAIL] ?? 0;
        $warnings = $results[self::WARN] ?? 0;

        $this->line("{$failed} to fix, {$warnings} to look at.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function checkEnvironment(): void
    {
        $this->expect(app()->isProduction(), 'Production mode', 'Set APP_ENV=production');
        $this->expect(! config('app.debug'), 'Error details hidden', 'Set APP_DEBUG=false');
        $this->expect(filled(config('app.key')), 'Application key', 'Run php artisan key:generate');
        $this->expect(str_starts_with((string) config('app.url'), 'https://'), 'Site address uses https', 'Set APP_URL=https://...');
        $this->expect(config('session.secure') === true, 'Sign-in cookie sent over https only', 'Set SESSION_SECURE_COOKIE=true');
        $this->expect(
            config('core.encrypt.password') !== 'sc3R7469' && config('core.encrypt.iv') !== '9572483695724836',
            'Own link encryption key',
            'Set CORE_ENCRYPT_PASSWORD and CORE_ENCRYPT_IV to random values'
        );
        $this->expect(! in_array(config('mail.default'), ['log', 'array', null], true), 'Email is really sent', 'Set the mail server in Settings > Mail');
        $this->expect(version_compare(PHP_VERSION, '8.4', '>='), 'PHP 8.4 or newer', 'Change the PHP version in cPanel', self::WARN);
        $this->expect(extension_loaded('gd'), 'PHP gd extension (captcha, images)', 'Enable gd in cPanel');
        $this->expect(config('cache.default') !== 'database', 'Cache store', 'Set CACHE_STORE=file', self::WARN);
        $this->expect(app()->configurationIsCached(), 'Configuration cached', 'Run php artisan optimize', self::WARN);
    }

    private function checkFiles(): void
    {
        $this->expect(is_file(public_path('build/manifest.json')), 'Website styles and scripts built', 'Upload a release package, or run npm run build');
        $this->expect(! is_file(Vite::hotFile()), 'No development server file', 'Delete public/hot');

        foreach ((array) config('filesystems.links') as $link => $target) {
            $this->expect(
                realpath($link) !== false && realpath($link) === realpath($target),
                'Uploaded files are reachable',
                'Run php artisan storage:link'
            );
        }

        $this->expect(is_writable(storage_path()) && is_writable(app()->bootstrapPath('cache')), 'storage and bootstrap/cache writable', 'Fix the folder permissions');
        $this->expect(is_writable(app()->environmentFilePath()), '.env writable (the Settings screen saves to it)', 'Fix the file permission', self::WARN);
        $this->expect(
            filled(config('passport.private_key')) || is_file(storage_path('oauth-private.key')),
            'API keys',
            'Run php artisan passport:keys',
            self::WARN
        );
    }

    private function checkAccounts(): void
    {
        $this->expect(
            ! User::query()->where('password', UserDatabaseSeeder::STOCK_PASSWORD_HASH)->exists(),
            'No administrator with the development password',
            'Change that password in Users'
        );
    }

    private function checkForms(SimpleCaptcha $captcha): void
    {
        $this->expect($captcha->isEnabled(), 'Captcha on public forms', 'Switch it on in Settings > Core');
    }

    private function checkDonations(): void
    {
        $this->expect(
            filled(config('donation.integrity.pins.upi_id')) && filled(config('donation.integrity.pins.upi_qr')),
            'Payment details pinned',
            'Run donation:check-payment-details --pin, then --show'
        );
        $this->expect((bool) config('donation.integrity.fail_closed'), 'Changed payment details are hidden', 'Set DONATION_INTEGRITY_FAIL_CLOSED=true');
        $this->expect(filled(config('donation.integrity.alert_emails')), 'Payment detail alerts have a recipient', 'Set DONATION_INTEGRITY_ALERT_EMAILS', self::WARN);
    }

    private function checkJobsAndBackups(): void
    {
        $this->expect(
            CronSchedule::query()->where('execute_date', '>=', now()->subMinutes(10))->exists(),
            'Scheduled jobs running',
            'Add the schedule:run line in cPanel > Cron Jobs, then wait a minute'
        );
        $this->expect(
            ! Schema::hasTable('failed_jobs') || DB::table('failed_jobs')->doesntExist(),
            'No failed background jobs',
            'See php artisan queue:failed',
            self::WARN
        );
        $this->expect($this->mysqldumpRuns(), 'mysqldump available for backups', 'Set DB_DUMP_BINARY_PATH, or rely on cPanel backups', self::WARN);
        $this->expect($this->hasRecentBackup(), 'Database backup from the last day', 'Run php artisan backup:run --only-db', self::WARN);
        $this->expect(filled(config('backup.notifications.mail.to')), 'Backup failures have a recipient', 'Set BACKUP_NOTIFICATION_EMAILS', self::WARN);
    }

    private function mysqldumpRuns(): bool
    {
        $folder = rtrim((string) config('database.connections.mysql.dump.dump_binary_path'), '/\\');

        try {
            return Process::run([($folder === '' ? '' : $folder.'/').'mysqldump', '--version'])->successful();
        } catch (Throwable) {
            return false;
        }
    }

    private function hasRecentBackup(): bool
    {
        $disk = Storage::disk('backups');

        return collect($disk->allFiles())
            ->contains(fn (string $file): bool => str_ends_with($file, '.zip') && $disk->lastModified($file) >= now()->subHours(26)->getTimestamp());
    }

    private function expect(bool $passes, string $check, string $remedy, string $otherwise = self::FAIL): void
    {
        $this->rows[] = $passes ? [self::OK, $check, ''] : [$otherwise, $check, $remedy];
    }
}
