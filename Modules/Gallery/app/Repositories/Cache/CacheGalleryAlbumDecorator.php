<?php

namespace Modules\Gallery\Repositories\Cache;

use Illuminate\Support\Collection;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Gallery\Repositories\GalleryAlbumRepository;
use Modules\Website\Repositories\Cache\AbstractCacheWebsiteDecorator;

/**
 * The public reads are not cached here: their photos change through another repository.
 */
class CacheGalleryAlbumDecorator extends AbstractCacheWebsiteDecorator implements GalleryAlbumRepository
{
    public function __construct(GalleryAlbumRepository $repository)
    {
        parent::__construct($repository, 'gallery_album', 'gallery');
    }

    public function forIndex(): Collection
    {
        return $this->repository->forIndex();
    }

    public function findEnabledBySlug(string $slug): ?GalleryAlbum
    {
        return $this->repository->findEnabledBySlug($slug);
    }
}
