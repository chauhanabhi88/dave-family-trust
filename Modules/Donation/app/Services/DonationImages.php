<?php

namespace Modules\Donation\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

/**
 * Every image is decoded and re-encoded before it is stored: that drops EXIF (including GPS)
 * and anything hidden in the file. Uploads go to the private `local` disk; only the donor
 * photo of a published story is copied, cropped, to the public disk.
 */
class DonationImages
{
    public const PRIVATE_DISK = 'local';

    public const PUBLIC_DISK = 'public';

    public function storePrivate(UploadedFile $file, string $path, int $maxLongEdge): string
    {
        $image = $this->read($file->getRealPath())->scaleDown($maxLongEdge, $maxLongEdge);
        Storage::disk(self::PRIVATE_DISK)->put($path, (string) $image->encode(new JpegEncoder(config('donation.screenshot.quality'), false, true)));

        return $path;
    }

    /**
     * The public 5:6 photo and its thumbnail for a donor story.
     *
     * @return array{photo: string, photo_thumb: string}
     */
    public function storeStoryPhoto(UploadedFile $file): array
    {
        return $this->crops((string) file_get_contents($file->getRealPath()));
    }

    /**
     * Publish a copy of the donor's private photo.
     *
     * @return array{photo: string, photo_thumb: string}|null
     */
    public function publishDonorPhoto(string $privatePath): ?array
    {
        $contents = Storage::disk(self::PRIVATE_DISK)->get($privatePath);

        return $contents === null ? null : $this->crops($contents);
    }

    /**
     * @return array{photo: string, photo_thumb: string}
     */
    private function crops(string $contents): array
    {
        $this->ensureMemory();

        $config = config('donation.donor_photo');
        $folder = 'donation/donors/'.now()->format('Y');
        $name = Str::random(40).'.webp';
        $paths = ['photo' => $folder.'/'.$name, 'photo_thumb' => $folder.'/thumbnails/'.$name];
        $sizes = ['photo' => [$config['width'], $config['height']], 'photo_thumb' => [$config['thumb_width'], $config['thumb_height']]];

        foreach ($sizes as $key => [$width, $height]) {
            $image = (new ImageManager(new Driver))->decodeBinary($contents)->cover($width, $height);
            Storage::disk(self::PUBLIC_DISK)->put($paths[$key], (string) $image->encode(new WebpEncoder($config['quality'], true)));
        }

        return $paths;
    }

    private function read(string $path): ImageInterface
    {
        $this->ensureMemory();

        return (new ImageManager(new Driver))->decodePath($path);
    }

    /**
     * Decoding a 12 MP phone photo needs well over PHP's default 128 MB.
     */
    private function ensureMemory(): void
    {
        $limit = (string) ini_get('memory_limit');
        if ($limit !== '-1' && (int) $limit < 512 && ! str_ends_with(strtoupper($limit), 'G')) {
            @ini_set('memory_limit', '512M');
        }
    }
}
