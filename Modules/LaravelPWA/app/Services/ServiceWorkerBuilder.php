<?php

namespace Modules\LaravelPWA\Services;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Modules\LaravelPWA\Support\PwaSettings;
use Throwable;

/**
 * What the service worker is told: its version, the files it keeps from the start, and which
 * paths it may or may not touch.
 */
class ServiceWorkerBuilder
{
    protected const ENTRIES = ['resources/css/frontend.css', 'resources/js/frontend.js'];

    public function __construct(protected PwaIconService $icons = new PwaIconService) {}

    /**
     * Changes on a deploy (new assets or worker code) and when the app settings change, which
     * makes installed apps drop their old caches.
     */
    public function version(): string
    {
        return substr(sha1((string) json_encode([
            (string) config('laravelpwa.version'),
            $this->buildManifest(),
            PwaSettings::all(),
            $this->precache(),
            (string) @file_get_contents(dirname(__DIR__, 2).'/resources/views/serviceworker.blade.php'),
        ])), 0, 16);
    }

    public function offlineUrl(): string
    {
        return route('offline', updateUrlParams(), false);
    }

    /**
     * @return list<string> same-origin paths
     */
    public function precache(): array
    {
        $files = [];
        $manifest = json_decode($this->buildManifest(), true) ?: [];
        foreach (self::ENTRIES as $entry) {
            $chunk = $manifest[$entry] ?? [];
            foreach (array_merge([$chunk['file'] ?? null], $chunk['css'] ?? []) as $file) {
                if ($file) {
                    $files[] = '/build/'.$file;
                }
            }
        }

        $files[] = $this->icons->url('192');

        if ($logo = $this->logo()) {
            $files[] = $logo;
        }

        return array_values(array_unique($files));
    }

    /**
     * The uploaded Trust logo as a same-origin path.
     */
    public function logo(): ?string
    {
        try {
            $logo = PwaSettings::get('logo', '', 'website');
            $disk = Storage::disk('public');

            return $logo !== '' && $disk->exists($logo) ? parse_url($disk->url($logo), PHP_URL_PATH) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Never intercepted and never stored: the admin, APIs, everything about a member's account,
     * the member directory, donation records and payment details, captchas.
     *
     * @return list<string> regular expressions matched against the path
     */
    public function never(): array
    {
        $admin = preg_quote(trim((string) config('core.admin-prefix'), '/'), '/');

        return [
            '^/'.$admin.'(/|$)',
            '^/api(/|$)',
            '^/oauth(/|$)',
            '^/my-account(/|$)',
            '^/member/',
            '^/customer(/|$)',
            '^/members(/|$)',
            '^/donation/',
            '^/storage/settings/donation/',
            '^/storage/donation/',
            '^/storage/member/',
            '^/storage/customer/',
            '^/captcha/',
            '^/visitors-online',
            '^/serviceworker\.js$',
            '^/manifest\.json$',
        ];
    }

    /**
     * Pages kept for reading offline. The last pattern is the CMS pages served at /{slug};
     * /donation is handled by the worker before these are looked at.
     *
     * @return list<string>
     */
    public function publicPages(): array
    {
        $pages = ['^/$', '^/management/', '^/knowledge/', '^/gallery(/|$)', '^/contact-us/?$', '^/donors/?$', '^/student-corner/?$'];

        if (Route::has('page')) {
            $pages[] = '^/[^/.]+/?$';
        }

        return $pages;
    }

    /**
     * The network-only page: a stored copy could show payment details that no longer match the
     * pinned ones.
     */
    public function donationPattern(): string
    {
        return '^/donation/?$';
    }

    protected function buildManifest(): string
    {
        return (string) @file_get_contents(public_path('build/manifest.json'));
    }
}
