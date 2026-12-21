<?php

namespace Modules\Gallery\Repositories\Cache;

use Illuminate\Support\Collection;
use Modules\Core\Repositories\Cache\BaseCacheDecorator;
use Modules\Gallery\Models\GalleryPhoto;
use Modules\Gallery\Repositories\GalleryPhotoRepository;

class CacheGalleryPhotoDecorator extends BaseCacheDecorator implements GalleryPhotoRepository
{
    public function __construct(GalleryPhotoRepository $repository)
    {
        parent::__construct();
        $this->entityName = config('gallery.gallery_photo.name');
        $this->repository = $repository;
    }

    public function forAlbum(int $albumId): Collection
    {
        return $this->repository->forAlbum($albumId);
    }

    public function append(int $albumId, array $data): GalleryPhoto
    {
        $photo = $this->repository->append($albumId, $data);
        $this->flushCacheFor($this->entityName);

        return $photo;
    }

    public function reorder(array $orderedIds, array $scope = []): void
    {
        $this->repository->reorder($orderedIds, $scope);
        $this->flushCacheFor($this->entityName);
    }
}
