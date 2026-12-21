<?php

namespace Modules\Website\Services;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\ImageManager;
use Modules\Website\Support\SiteSettings;
use Throwable;

/**
 * The browser and home-screen icons made from the `favicon` setting (04 §5). They are built
 * the first time a page needs them, into a folder named after the uploaded file, so a new
 * upload gets new URLs and no cached icon can be served.
 */
class Favicons
{
    public const FOLDER = 'settings/website/icons';

    /**
     * @return array{icon?: string, png?: string, apple?: string} empty when no favicon is uploaded
     */
    public function links(): array
    {
        try {
            $source = SiteSettings::get('favicon');
            $disk = Storage::disk('public');

            if (! is_string($source) || $source === '' || ! $disk->exists($source)) {
                return [];
            }

            $folder = self::FOLDER.'/'.substr(sha1($source), 0, 12);

            // favicon.ico is written last, so its presence means the whole set is there.
            if (! $disk->exists($folder.'/favicon.ico') && ! $this->generate($source, $folder)) {
                // An .ico or .svg upload can't be resized here: link the file itself.
                return ['icon' => $disk->url($source)];
            }

            return [
                'icon' => $disk->url($folder.'/favicon.ico'),
                'png' => $disk->url($folder.'/favicon-32.png'),
                'apple' => $disk->url($folder.'/apple-touch-icon.png'),
            ];
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }

    protected function generate(string $source, string $folder): bool
    {
        if (! in_array(strtolower(pathinfo($source, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'webp'], true)) {
            return false;
        }

        $disk = Storage::disk('public');
        $manager = new ImageManager(new Driver);
        $contents = (string) $disk->get($source);

        $small = (string) $manager->decodeBinary($contents)->cover(32, 32)->encode(new PngEncoder);
        // iOS paints transparent pixels black, so the home-screen icon gets a white background.
        $touch = (string) $manager->decodeBinary($contents)->cover(180, 180)->fillTransparentAreas('ffffff')->encode(new PngEncoder);

        // Icons of an earlier upload are no longer linked.
        $disk->deleteDirectory(self::FOLDER);

        $disk->put($folder.'/favicon-32.png', $small);
        $disk->put($folder.'/apple-touch-icon.png', $touch);
        $disk->put($folder.'/favicon.ico', $this->icoFromPng($small, 32));

        return true;
    }

    /**
     * An .ico file holding one PNG image, which every current browser reads.
     */
    protected function icoFromPng(string $png, int $size): string
    {
        $header = pack('vvv', 0, 1, 1);
        $entry = pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($png), 22);

        return $header.$entry.$png;
    }
}
