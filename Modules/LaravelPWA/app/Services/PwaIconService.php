<?php

namespace Modules\LaravelPWA\Services;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\Alignment;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\ImageManager;
use Modules\LaravelPWA\Support\PwaSettings;
use Throwable;

/**
 * The app icons, made from the `app_icon` setting, else the website favicon, else the bundled
 * one. They are built on first use into a folder named after the source file, so a new upload
 * gets new URLs.
 */
class PwaIconService
{
    public const FOLDER = 'pwa';

    public const SIZES = ['192' => 192, '512' => 512, 'maskable-512' => 512, '180' => 180];

    /**
     * A favicon smaller than this would look blurred as an app icon.
     */
    protected const MIN_FAVICON = 192;

    public function url(string $size): string
    {
        return route('pwa.icon', ['size' => $size], false).'?v='.$this->version();
    }

    /**
     * Absolute path of the icon file, built first if it is not there yet.
     */
    public function path(string $size): string
    {
        try {
            $disk = Storage::disk('public');
            $folder = self::FOLDER.'/'.$this->version();
            $file = $folder.'/icon-'.$size.'.png';

            if (! $disk->exists($file)) {
                $this->generate($folder);
            }

            return $disk->path($file);
        } catch (Throwable $e) {
            report($e);

            return $this->bundled();
        }
    }

    /**
     * Changes when the source image or the background colour does.
     */
    public function version(): string
    {
        $source = $this->source();

        return substr(sha1($source.'|'.@filemtime($source).'|'.PwaSettings::backgroundColor()), 0, 12);
    }

    public function bundled(): string
    {
        return dirname(__DIR__, 2).'/resources/assets/images/pwa-default.png';
    }

    protected function source(): string
    {
        try {
            $disk = Storage::disk('public');

            $icon = PwaSettings::get('app_icon');
            if ($icon !== '' && $disk->exists($icon)) {
                return $disk->path($icon);
            }

            $favicon = PwaSettings::get('favicon', '', 'website');
            if (in_array(strtolower(pathinfo($favicon, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'webp'], true) && $disk->exists($favicon)) {
                $dimensions = @getimagesize($disk->path($favicon));
                if ($dimensions && min($dimensions[0], $dimensions[1]) >= self::MIN_FAVICON) {
                    return $disk->path($favicon);
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $this->bundled();
    }

    protected function generate(string $folder): void
    {
        $manager = new ImageManager(new Driver);
        $contents = (string) file_get_contents($this->source());
        $background = PwaSettings::backgroundColor();
        $png = new PngEncoder;

        $icons = [];
        foreach (self::SIZES as $name => $size) {
            $icons[$name] = match ((string) $name) {
                // Android crops maskable icons to its own shape: the logo sits at 80% on a full square.
                'maskable-512' => $manager->createImage($size, $size)->fill($background)
                    ->insert($manager->decodeBinary($contents)->cover(410, 410), 0, 0, Alignment::CENTER),
                // iOS paints transparent pixels black.
                '180' => $manager->decodeBinary($contents)->cover($size, $size)->fillTransparentAreas($background),
                default => $manager->decodeBinary($contents)->cover($size, $size),
            };
        }

        $disk = Storage::disk('public');

        // Icons of an earlier source are no longer linked.
        foreach ($disk->directories(self::FOLDER) as $old) {
            if ($old !== $folder) {
                $disk->deleteDirectory($old);
            }
        }

        foreach ($icons as $name => $image) {
            $disk->put($folder.'/icon-'.$name.'.png', (string) $image->encode($png));
        }
    }
}
