<?php

namespace Modules\Theme\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Everything the public layout needs to draw the header, menu and footer.
 *
 * The Website module supplies a richer `$site` array through its view composer (database
 * driven menu, committees, knowledge pages, visitors). Until then, and whenever a key is
 * missing, this class fills in safe defaults from the `website` settings and the app
 * config, so the layout never fails and never needs the database to render.
 *
 * Menu item shape: ['label', 'url', 'routes' => string[] (active patterns),
 * 'children' => list of ['label', 'url', 'routes'] or ['heading' => 'Label'], 'cta' => bool].
 *
 * @phpstan-type MenuItem array{label: string, url: string, routes?: list<string>, children?: list<array<string, mixed>>, cta?: bool}
 */
class SiteLayoutData
{
    /**
     * @param  array<string, mixed>  $supplied  values from the Website composer, if any
     * @return array<string, mixed>
     */
    public static function resolve(array $supplied = []): array
    {
        $name = self::setting('site_name', (string) config('app.name', 'Trust'));
        $year = now()->year;

        $defaults = [
            'name' => $name,
            'tagline' => self::setting('tagline', ''),
            'logo' => self::logoUrl(),
            'favicons' => [],
            'email' => self::setting('header_email', ''),
            'phones' => self::phones(self::setting('header_phones', '')),
            'menu' => self::defaultMenu(),
            'guide' => self::guideLinks(),
            'knowledge' => [],
            'quick_links' => self::quickLinks(),
            'follow_text' => self::setting('footer_follow_text', 'Follow the Trust for news, events and photos.'),
            'social' => array_filter([
                'Facebook' => self::setting('facebook_url', ''),
                'X (Twitter)' => self::setting('twitter_url', ''),
                'YouTube' => self::setting('youtube_url', ''),
            ]),
            'address' => self::setting('office_address', ''),
            'office_email' => self::setting('office_email', ''),
            'copyright' => str_replace(['{year}', '{site_name}'], [(string) $year, $name], self::setting('copyright_text', '© {year} {site_name}. All rights reserved.')),
            'developer_credit' => self::setting('developer_credit', ''),
            'developer_url' => self::setting('developer_credit_url', ''),
            'policy_links' => [],
            'visitors' => null,
            'visitors_url' => null,
            'member' => self::member(),
            'login_url' => self::route('customer.login', '#'),
            'account_url' => self::route('customer.myaccount', self::route('customer.login', '#')),
            'logout_url' => self::route('customer.logout', '#'),
            'donation_url' => self::route('donation.index', '#'),
            'pwa' => false,
            'flash_clear_cache' => (bool) session('pwa_clear'),
        ];

        return array_replace($defaults, $supplied);
    }

    /**
     * A setting from the `website` group. Never throws: the layout must render even when
     * the settings table or row is missing.
     */
    public static function setting(string $key, string $default = ''): string
    {
        try {
            $value = function_exists('settings') ? settings('website', $key) : null;
        } catch (Throwable) {
            $value = null;
        }

        return is_string($value) && trim($value) !== '' ? $value : $default;
    }

    /**
     * URL of the Trust logo from the `website` settings, or null when none is uploaded.
     */
    public static function logoUrl(): ?string
    {
        $logo = self::setting('logo');
        if ($logo === '' || ! function_exists('getImageUrl')) {
            return null;
        }

        try {
            return getImageUrl(['module' => 'website', 'image' => $logo]) ?: null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * True when the uploaded logo is a wide lockup: the name is drawn inside it, so it is shown
     * at its own shape with no text beside it. A square mark, or a file that cannot be
     * measured, keeps the text.
     */
    public static function logoIsWide(): bool
    {
        $logo = self::setting('logo');
        if ($logo === '') {
            return false;
        }

        try {
            $disk = Storage::disk('public');
            $file = $disk->exists($logo) ? $disk->path($logo) : public_path('storage/website/'.$logo);
            if (! is_file($file)) {
                return false;
            }

            [$width, $height] = str_ends_with(strtolower($file), '.svg')
                ? self::svgSize((string) file_get_contents($file))
                : (getimagesize($file) ?: [0, 0]);
        } catch (Throwable) {
            return false;
        }

        return $height > 0 && $width / $height >= 2;
    }

    /**
     * Width and height of an SVG from its root tag: the viewBox, else the two attributes.
     *
     * @return array{0: float, 1: float}
     */
    private static function svgSize(string $svg): array
    {
        if (! preg_match('/<svg\b[^>]*>/i', $svg, $tag)) {
            return [0.0, 0.0];
        }

        if (preg_match('/\sviewBox\s*=\s*["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $tag[0], $box)) {
            return [(float) $box[1], (float) $box[2]];
        }

        $size = fn (string $name): float => preg_match('/\s'.$name.'\s*=\s*["\']\s*([\d.]+)(px)?\s*["\']/i', $tag[0], $found) ? (float) $found[1] : 0.0;

        return [$size('width'), $size('height')];
    }

    /**
     * URL of an image uploaded through Settings (a path on the public disk), or null.
     */
    public static function uploadedImageUrl(string $key): ?string
    {
        $path = self::setting($key);

        try {
            return $path !== '' && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<array{label: string, tel: string}>
     */
    public static function phones(string $lines): array
    {
        $phones = [];
        foreach (preg_split('/\R/', $lines) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $phones[] = ['label' => $line, 'tel' => preg_replace('/[^0-9+]/', '', $line) ?? ''];
        }

        return $phones;
    }

    public static function route(string $name, string $fallback = '#'): string
    {
        try {
            return Route::has($name) ? route($name, updateUrlParams(['type' => config('core.route_type')])) : $fallback;
        } catch (Throwable) {
            return $fallback;
        }
    }

    /**
     * @return array{name: string}|null
     */
    public static function member(): ?array
    {
        try {
            $member = auth('customer')->user();
        } catch (Throwable) {
            return null;
        }

        return $member ? ['name' => trim((string) ($member->first_name ?? ''))] : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function defaultMenu(): array
    {
        $management = [
            // ['label' => 'Past Chairmen', 'url' => self::route('management.past_chairmen'), 'routes' => ['management.past_chairmen']],
            ['label' => 'Board of Trustees', 'url' => self::route('management.trustees'), 'routes' => ['management.trustees']],
        ];

        return [
            ['label' => 'Home', 'url' => self::route('homepage', url('/')), 'routes' => ['homepage']],
            ['label' => 'Management', 'url' => '#', 'routes' => ['management.*'], 'children' => $management],
            ['label' => 'Members', 'url' => self::route('member.directory'), 'routes' => ['member.directory', 'member.profile']],
            ['label' => 'Gallery', 'url' => self::route('gallery.index'), 'routes' => ['gallery.*']],
            ['label' => 'Contact Us', 'url' => self::route('contact.index'), 'routes' => ['contact.*']],
        ];
    }

    /**
     * @return list<array{label: string, url: string, routes: list<string>}>
     */
    public static function guideLinks(): array
    {
        return [
            ['label' => 'Members', 'url' => self::route('member.directory'), 'routes' => ['member.directory']],
            ['label' => 'Donation', 'url' => self::route('donation.index'), 'routes' => ['donation.*']],
            ['label' => 'Gallery', 'url' => self::route('gallery.index'), 'routes' => ['gallery.*']],
            ['label' => 'Contact Us', 'url' => self::route('contact.index'), 'routes' => ['contact.*']],
        ];
    }

    /**
     * @return list<array{label: string, url: string, routes: list<string>}>
     */
    public static function quickLinks(): array
    {
        return self::guideLinks();
    }

    /**
     * True when the request is on one of the given route-name patterns.
     *
     * @param  list<string>  $patterns
     */
    public static function isActive(array $patterns): bool
    {
        return $patterns !== [] && request()->routeIs(...$patterns);
    }
}
