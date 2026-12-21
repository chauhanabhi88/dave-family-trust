<?php

namespace Modules\Management\Repositories\Cache;

use Illuminate\Support\Collection;
use Modules\Management\Repositories\TrusteeRepository;
use Modules\Website\Repositories\Cache\AbstractCacheWebsiteDecorator;

class CacheTrusteeDecorator extends AbstractCacheWebsiteDecorator implements TrusteeRepository
{
    public function __construct(TrusteeRepository $repository)
    {
        parent::__construct($repository, 'trustee', 'management');
    }

    public function listEnabled(): Collection
    {
        return $this->repository->listEnabled();
    }

    public function forHome(int $limit = 2): Collection
    {
        return $this->repository->forHome($limit);
    }
}
