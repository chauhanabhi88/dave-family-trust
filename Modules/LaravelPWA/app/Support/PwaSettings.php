<?php

namespace Modules\LaravelPWA\Support;

use Throwable;

/**
 * Read access to the `laravelpwa` settings. Nothing here throws, so the manifest, worker and
 * offline page still answer when the database is unreachable.
 */
class PwaSettings
{
    /**
     * @return array<string, mixed>
     */
    public static function all(string $module = 'laravelpwa'): array
    {
        try {
            $values = settings($module);
        } catch (Throwable) {
            $values = null;
        }

        return is_array($values) ? $values : [];
    }

    public static function get(string $key, string $default = '', string $module = 'laravelpwa'): string
    {
        $value = self::all($module)[$key] ?? null;

        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : $default;
    }

    public static function enabled(): bool
    {
        return (int) self::get('pwa_enabled') === (int) config('core.yes');
    }

    public static function showInstallPrompt(): bool
    {
        return (int) self::get('show_install_prompt', (string) config('core.yes')) === (int) config('core.yes');
    }

    public static function appName(): string
    {
        return self::get('app_name', self::get('site_name', (string) config('laravelpwa.app_name'), 'website'));
    }

    public static function shortName(): string
    {
        return self::get('short_name', (string) config('laravelpwa.short_name'));
    }

    public static function description(): string
    {
        return self::get('description', self::get('default_meta_description', self::appName(), 'website'));
    }

    public static function themeColor(): string
    {
        return self::color('theme_color');
    }

    public static function backgroundColor(): string
    {
        return self::color('background_color');
    }

    public static function offlineMessage(): string
    {
        return self::get('offline_message', (string) config('laravelpwa.offline_message'));
    }

    protected static function color(string $key): string
    {
        $color = self::get($key);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : (string) config('laravelpwa.'.$key);
    }
}
