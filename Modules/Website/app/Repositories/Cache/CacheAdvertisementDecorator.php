<?php

namespace Modules\Website\Repositories\Cache;

use Illuminate\Support\Collection;
use Modules\Website\Repositories\AdvertisementRepository;

class CacheAdvertisementDecorator extends AbstractCacheWebsiteDecorator implements AdvertisementRepository
{
    public function __construct(AdvertisementRepository $repository)
    {
        parent::__construct($repository, 'advertisement');
    }

    /**
     * Not cached: whether an ad is live depends on today's date, which changes without a write.
     */
    public function live(int $limit): Collection
    {
        return $this->repository->live($limit);
    }
}
