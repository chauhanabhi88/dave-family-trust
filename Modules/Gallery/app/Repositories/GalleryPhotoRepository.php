<?php

namespace Modules\Gallery\Repositories;

use Illuminate\Support\Collection;
use Modules\Core\Repositories\BaseRepository;
use Modules\Gallery\Models\GalleryPhoto;

interface GalleryPhotoRepository extends BaseRepository
{
    /**
     * @return Collection<int, GalleryPhoto>
     */
    public function forAlbum(int $albumId): Collection;

    /**
     * Add a photo at the end of the album.
     *
     * @param  array<string, mixed>  $data
     */
    public function append(int $albumId, array $data): GalleryPhoto;

    /**
     * @param  array<int, int|string>  $orderedIds
     *
     * @throws \InvalidArgumentException when an id is not a photo of the album
     */
    public function reorder(array $orderedIds, array $scope = []): void;
}
