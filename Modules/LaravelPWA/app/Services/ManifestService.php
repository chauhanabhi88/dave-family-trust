<?php

namespace Modules\LaravelPWA\Services;

use Illuminate\Support\Facades\Route;
use Modules\LaravelPWA\Support\PwaSettings;

/**
 * The web app manifest, built from settings.
 */
class ManifestService
{
    /**
     * Home-screen shortcuts, shown when the route exists.
     *
     * @var array<string, string>
     */
    protected const SHORTCUTS = [
        'member.directory' => 'Members',
        'donation.index' => 'Donation',
        'gallery.index' => 'Gallery',
        'contact.index' => 'Contact Us',
    ];

    public function __construct(protected PwaIconService $icons = new PwaIconService) {}

    /**
     * @return array<string, mixed>
     */
    public function generate(): array
    {
        $icon = fn (string $size, string $pixels, string $purpose): array => [
            'src' => $this->icons->url($size), 'sizes' => $pixels, 'type' => 'image/png', 'purpose' => $purpose,
        ];

        $shortcuts = [];
        foreach (self::SHORTCUTS as $name => $label) {
            if (Route::has($name)) {
                $shortcuts[] = [
                    'name' => $label,
                    'url' => route($name, updateUrlParams(), false),
                    'icons' => [$icon('192', '192x192', 'any')],
                ];
            }
        }

        return [
            'id' => '/',
            'name' => PwaSettings::appName(),
            'short_name' => PwaSettings::shortName(),
            'description' => PwaSettings::description(),
            'lang' => 'en',
            'dir' => 'ltr',
            'start_url' => '/?source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'theme_color' => PwaSettings::themeColor(),
            'background_color' => PwaSettings::backgroundColor(),
            'categories' => ['lifestyle', 'social'],
            'icons' => [
                $icon('192', '192x192', 'any'),
                $icon('512', '512x512', 'any'),
                $icon('maskable-512', '512x512', 'maskable'),
            ],
            'shortcuts' => $shortcuts,
        ];
    }
}
