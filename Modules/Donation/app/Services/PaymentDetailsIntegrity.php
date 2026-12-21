<?php

namespace Modules\Donation\Services;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use Modules\Donation\Http\Controllers\DonationController;
use Modules\Donation\Models\DonationIntegrityCheck;
use Modules\Settings\Models\Settings;
use Throwable;

/**
 * Compares what donors are shown with the values the developer pinned in .env, so that a
 * changed setting, a swapped QR file or an edited page cannot send money elsewhere.
 */
class PaymentDetailsIntegrity
{
    /**
     * Items that are pinned in .env. `upi_qr` is the SHA-256 of the image file.
     *
     * @var list<string>
     */
    public const ITEMS = ['upi_id', 'upi_payee_name', 'bank_account_number', 'bank_ifsc', 'bank_account_name', 'upi_qr'];

    /**
     * Free-text settings printed on the donation page.
     *
     * @var list<string>
     */
    private const TEXT_SETTINGS = [
        'intro_text', 'payment_instructions', 'verification_note', 'bank_name', 'bank_branch', 'bank_account_type', 'upi_payee_name',
    ];

    private const IFSC = '/^[A-Z]{4}0[A-Z0-9]{6}$/';

    /** A UPI address: `name@bank`, without the dot-something of an email address. */
    private const VPA = '/(?<![\w.\-@])[a-z0-9][\w.\-]*@[a-z][a-z0-9]+(?![\w\-@]|\.[a-z0-9])/i';

    public function __construct(private IntegrityAlerter $alerter) {}

    /**
     * The guard used on every page view, cached for a minute. Editing the settings or
     * replacing the QR file changes the cache key, so both take effect at once.
     */
    public function forPage(bool $scanning = false): IntegrityReport
    {
        if ($scanning) {
            return $this->evaluate($this->settingsRow()[0], false);
        }

        [$settings, $rowKey] = $this->settingsRow();
        $qr = (string) ($settings['upi_qr_image'] ?? '');
        $disk = Storage::disk('public');
        $file = $qr !== '' && $disk->exists($qr) ? $disk->lastModified($qr).'-'.$disk->size($qr) : 'none';
        $key = 'donation.integrity.'.md5($rowKey.'|'.$qr.'|'.$file.'|'.json_encode(config('donation.integrity')).'|'.$this->lastScanId());

        return IntegrityReport::fromArray(Cache::remember($key, 60, fn () => $this->check('page')->toArray()));
    }

    /**
     * Run a check, log it and send whatever alert is due.
     *
     * @param  string  $trigger  cron, page, settings_saved or manual
     * @param  bool  $scanPage  also read the rendered donation page
     */
    public function check(string $trigger, bool $scanPage = false, ?string $adminName = null): IntegrityReport
    {
        [$settings] = $this->settingsRow();
        $report = $this->evaluate($settings, true);

        if ($scanPage) {
            $scan = $this->scanRenderedPage($report);
            if ($scan !== null) {
                $report = $this->withItem($report, 'rendered_page', $scan);
            }
        }

        $this->alerter->record($report, $trigger, $adminName);

        return $report;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  bool  $carryScan  keep a failed page scan failing until a later scan passes
     */
    private function evaluate(array $settings, bool $carryScan): IntegrityReport
    {
        $items = [];
        $values = [];
        $hashes = [];
        $showBank = (int) ($settings['show_bank_details'] ?? config('donation.defaults.show_bank_details')) === (int) config('core.yes');

        foreach (self::ITEMS as $item) {
            $pin = trim((string) config('donation.integrity.pins.'.$item));

            if ($item === 'upi_qr') {
                $path = trim((string) ($settings['upi_qr_image'] ?? ''));
                $value = $path;
                $found = $path !== '' && Storage::disk('public')->exists($path)
                    ? hash_file('sha256', Storage::disk('public')->path($path))
                    : '';
                $hashes[$item] = $found;
                $matches = $found !== '' && hash_equals(strtolower($pin), $found);
                $shown = $path !== '';
            } else {
                $value = trim((string) ($settings[$item] ?? ''));
                if (str_starts_with($item, 'bank_') && ! $showBank) {
                    $value = '';
                }
                $found = $value;
                $hashes[$item] = $this->normalize($item, $value);
                $matches = hash_equals($this->normalize($item, $pin), $this->normalize($item, $value))
                    && ($item !== 'bank_ifsc' || preg_match(self::IFSC, strtoupper($value)));
                $shown = $value !== '';
            }

            $status = match (true) {
                ! $shown => 'empty',
                $pin === '' => 'unpinned',
                (bool) $matches => 'ok',
                default => 'mismatch',
            };

            $items[$item] = ['status' => $status, 'expected' => $this->mask($pin), 'found' => $this->mask($found)];
            $values[$item] = $value;
        }

        $items['page_text'] = $this->checkText(implode("\n", array_map(fn (string $key) => (string) ($settings[$key] ?? ''), self::TEXT_SETTINGS)));

        if ($carryScan && ($last = $this->lastScan()) && $last['status'] === 'mismatch') {
            $items['rendered_page'] = $last;
        }

        return new IntegrityReport(
            $items,
            $values,
            $this->resultOf($items),
            hash('sha256', json_encode($hashes)),
            (bool) config('donation.integrity.fail_closed'),
        );
    }

    /**
     * @param  array<string, array{status: string, expected: string, found: string}>  $items
     */
    private function resultOf(array $items): int
    {
        $statuses = array_column($items, 'status');

        return match (true) {
            in_array('mismatch', $statuses, true) => DonationIntegrityCheck::MISMATCH,
            in_array('unpinned', $statuses, true) => DonationIntegrityCheck::WARNING,
            default => DonationIntegrityCheck::OK,
        };
    }

    /**
     * @param  array{status: string, expected: string, found: string}  $item
     */
    private function withItem(IntegrityReport $report, string $key, array $item): IntegrityReport
    {
        $items = $report->items;
        $items[$key] = $item;

        return new IntegrityReport($items, $report->values, $this->resultOf($items), $report->fingerprint, $report->failClosed);
    }

    /**
     * A free-text setting must not name a payment address or bank branch other than the pinned one.
     *
     * @return array{status: string, expected: string, found: string}
     */
    private function checkText(string $text): array
    {
        $foreign = $this->foreignPayee($text);

        return $foreign === null
            ? ['status' => 'ok', 'expected' => '', 'found' => '']
            : ['status' => 'mismatch', 'expected' => '', 'found' => $this->mask($foreign)];
    }

    private function foreignPayee(string $text): ?string
    {
        $upiId = strtolower(trim((string) config('donation.integrity.pins.upi_id')));
        if ($upiId !== '') {
            preg_match_all(self::VPA, $text, $addresses);
            preg_match_all('/upi:\/\/pay\?[^"\'\s<]*?pa=([^&"\'\s<]+)/i', $text, $links);
            foreach (array_merge($addresses[0], array_map('rawurldecode', $links[1])) as $found) {
                if (strtolower(rtrim($found, '.')) !== $upiId) {
                    return $found;
                }
            }
        }

        $ifsc = strtoupper(trim((string) config('donation.integrity.pins.bank_ifsc')));
        if ($ifsc !== '') {
            preg_match_all('/(?<![A-Z0-9])[A-Z]{4}0[A-Z0-9]{6}(?![A-Z0-9])/', $text, $codes);
            foreach ($codes[0] as $found) {
                if ($found !== $ifsc) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * Read the donation page as a visitor gets it. Returns null when it could not be rendered.
     *
     * @return array{status: string, expected: string, found: string}|null
     */
    private function scanRenderedPage(IntegrityReport $report): ?array
    {
        try {
            $html = $this->renderPage();
        } catch (Throwable $e) {
            Log::error('The donation page could not be rendered for the payment-details check.', ['error' => $e->getMessage()]);

            return null;
        }

        $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5);
        $failed = fn (string $found) => ['status' => 'mismatch', 'expected' => '', 'found' => $found];

        if (($foreign = $this->foreignPayee($text)) !== null) {
            return $failed($this->mask($foreign));
        }

        // The last scan's own result does not count here: this scan replaces it.
        $itemsFailing = array_diff_key($report->failures(), ['rendered_page' => true]) !== [];

        // Every item is fine, so the page must show the approved values and nothing replaces them.
        if (! $itemsFailing) {
            foreach (['upi_id', 'bank_ifsc', 'bank_account_number'] as $item) {
                if ($report->items[$item]['status'] === 'ok' && ! str_contains($text, $report->values[$item])) {
                    return $failed($item.' is missing from the page');
                }
            }
        }

        preg_match_all('/<img\b[^>]*(?:data-upi-qr|alt="UPI QR)[^>]*>/i', $html, $images);
        $expected = $report->items['upi_qr']['status'] !== 'empty' && $report->values['upi_qr'] !== ''
            ? Storage::disk('public')->url($report->values['upi_qr'])
            : null;

        foreach ($images[0] as $image) {
            preg_match('/\ssrc="([^"]*)"/i', $image, $source);
            if (html_entity_decode($source[1] ?? '') !== $expected) {
                return $failed('unexpected QR image');
            }
        }

        if (! $itemsFailing && $report->items['upi_qr']['status'] === 'ok' && $images[0] === []) {
            return $failed('QR image is missing from the page');
        }

        return ['status' => 'ok', 'expected' => '', 'found' => ''];
    }

    /**
     * Inside a web request (the "Run check now" button) the view is rendered directly, so that
     * the admin's session is left alone. From the console it goes through the HTTP kernel.
     */
    protected function renderPage(): string
    {
        $previous = app('request');
        $request = Request::create(route('donation.index'), 'GET', server: ['HTTP_USER_AGENT' => 'DonationIntegrityBot']);
        $request->attributes->set('donation_scan', true);

        if ($previous->route() !== null) {
            return app()->call([app(DonationController::class), 'index'], ['request' => $request])->render();
        }

        view()->shared('errors') ?? view()->share('errors', new ViewErrorBag);

        try {
            $response = app(HttpKernel::class)->handle($request);
        } finally {
            app()->instance('request', $previous);
            Facade::clearResolvedInstance('request');
        }

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException('The donation page answered '.$response->getStatusCode().'.');
        }

        return (string) $response->getContent();
    }

    /**
     * @return array{status: string, expected: string, found: string}|null
     */
    private function lastScan(): ?array
    {
        return $this->lastScanRow()?->details['rendered_page'] ?? null;
    }

    private function lastScanId(): int
    {
        return (int) $this->lastScanRow()?->id;
    }

    private function lastScanRow(): ?DonationIntegrityCheck
    {
        // Only real scans count: a row that merely carried the last result has another trigger.
        return DonationIntegrityCheck::query()
            ->whereIn('trigger', ['cron', 'manual'])
            ->whereJsonContainsKey('details->rendered_page')
            ->latest('id')
            ->first();
    }

    /**
     * Read the settings row itself, never a cached copy: the check runs while a save is still
     * in progress.
     *
     * @return array{0: array<string, mixed>, 1: string}
     */
    private function settingsRow(): array
    {
        $raw = (string) Settings::query()->where('name', 'donation')->value('value');
        $stored = json_decode($raw, true) ?: [];

        return [$stored, md5($raw)];
    }

    private function normalize(string $item, string $value): string
    {
        return match ($item) {
            'bank_account_number' => preg_replace('/[\s\-]+/', '', $value),
            'bank_ifsc' => strtoupper(trim($value)),
            'upi_id' => strtolower(trim($value)),
            default => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value))),
        };
    }

    /**
     * Only the last four characters ever reach a log, a mail or an admin screen.
     */
    public static function mask(string $value): string
    {
        if ($value === '') {
            return '';
        }

        return '••••'.(mb_strlen($value) > 4 ? mb_substr($value, -4) : '');
    }
}
