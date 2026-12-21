<?php

namespace Modules\Donation\Repositories\Cache;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Donation\Repositories\DonorStoryRepository;
use Modules\Website\Repositories\Cache\AbstractCacheWebsiteDecorator;

/**
 * The wall keeps its own cache in the Eloquent repository.
 */
class CacheDonorStoryDecorator extends AbstractCacheWebsiteDecorator implements DonorStoryRepository
{
    public function __construct(DonorStoryRepository $repository)
    {
        parent::__construct($repository, 'donor_story', 'donation');
    }

    public function forWall(?int $limit = null): Collection
    {
        return $this->repository->forWall($limit);
    }

    public function paginatePublic(int $perPage = 12): LengthAwarePaginator
    {
        return $this->repository->paginatePublic($perPage);
    }
}
