<?php

namespace Modules\Management\Repositories\Cache;

use Illuminate\Support\Collection;
use Modules\Management\Repositories\PastChairmanRepository;
use Modules\Website\Repositories\Cache\AbstractCacheWebsiteDecorator;

class CachePastChairmanDecorator extends AbstractCacheWebsiteDecorator implements PastChairmanRepository
{
    public function __construct(PastChairmanRepository $repository)
    {
        parent::__construct($repository, 'past_chairman', 'management');
    }

    public function listEnabled(): Collection
    {
        return $this->repository->listEnabled();
    }
}
