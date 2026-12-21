<?php

namespace Modules\Gallery\Repositories;

use Illuminate\Support\Collection;
use Modules\Gallery\Models\GalleryAlbum;
use Modules\Website\Repositories\WebsiteEntityRepository;

interface GalleryAlbumRepository extends WebsiteEntityRepository
{
    /**
     * Enabled albums in display order, with their cover and photo count.
     *
     * @return Collection<int, GalleryAlbum>
     */
    public function forIndex(): Collection;

    /**
     * An enabled, not deleted album with its photos in order.
     */
    public function findEnabledBySlug(string $slug): ?GalleryAlbum;
}
