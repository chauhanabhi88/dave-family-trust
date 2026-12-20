<?php

namespace Modules\Website\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Read access to the `website` settings that never throws, so the public layout renders
 * even when the settings row is missing.
 */
class SiteSettings
{
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $value = settings('website', $key);
        } catch (Throwable) {
            $value = null;
        }

        return $value === null || (is_string($value) && trim($value) === '') ? $default : $value;
    }

    /**
     * Public URL of an image setting (uploaded under `settings/website/` on the public disk).
     */
    public static function imageUrl(string $key): ?string
    {
        $path = self::get($key);

        return is_string($path) && $path !== '' && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : null;
    }

    /**
     * One entry per non-empty line of a textarea setting.
     *
     * @return list<string>
     */
    public static function lines(string $key): array
    {
        $value = self::get($key, '');

        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $value) ?: []), fn ($line) => $line !== ''));
    }

    /**
     * The `home_section_order` setting as a clean list: unknown keys dropped, missing keys appended.
     *
     * @return list<string>
     */
    public static function sectionOrder(): array
    {
        $known = config('website.home_sections');
        $wanted = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) self::get('home_section_order', ''))), fn ($key) => in_array($key, $known, true))));

        return array_merge($wanted, array_values(array_diff($known, $wanted)));
    }
}
