<?php

namespace Modules\Member\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Member\Repositories\MemberProfileRepository;

/**
 * Member and family photos on the public disk. A photo waiting for approval lives under its
 * change request's folder (random file names) and is moved to `member/photos` on approval.
 */
class MemberPhotos
{
    public const DISK = 'public';

    public function __construct(private MemberProfileRepository $profiles) {}

    /**
     * @return array{path: string, thumb: string}
     */
    public function store(UploadedFile $file, string $folder, bool $family = false): array
    {
        $size = config($family ? 'member.family_photo' : 'member.photo');

        $stored = $this->profiles->storeImage($file, $folder, [
            'max_width' => $size['size'],
            'max_height' => $size['size'],
            'fit' => 'cover',
            'thumb' => ['w' => $size['thumb'], 'h' => $size['thumb'], 'fit' => 'cover'],
        ], self::DISK);

        return ['path' => $stored['path'], 'thumb' => $stored['thumb']];
    }

    /**
     * Copy a pending photo into the permanent folder. The pending copy is removed with its
     * folder once the database change has been committed.
     *
     * @param  array{path: string, thumb: string}  $photo
     * @return array{photo: string, photo_thumb: string}
     */
    public function promote(array $photo): array
    {
        $disk = Storage::disk(self::DISK);
        $path = 'member/photos/'.basename($photo['path']);
        $thumb = 'member/photos/thumbnails/'.basename($photo['thumb']);

        $disk->copy($photo['path'], $path);
        $disk->copy($photo['thumb'], $thumb);

        return ['photo' => $path, 'photo_thumb' => $thumb];
    }

    public function delete(?string ...$paths): void
    {
        $paths = array_values(array_filter($paths));

        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }

    public function deleteFolder(string $folder): void
    {
        Storage::disk(self::DISK)->deleteDirectory($folder);
    }

    public function url(?string $path): ?string
    {
        return $path ? Storage::disk(self::DISK)->url($path) : null;
    }
}
