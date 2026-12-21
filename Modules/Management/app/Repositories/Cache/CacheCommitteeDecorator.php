<?php

namespace Modules\Management\Repositories\Cache;

use Modules\Management\Models\Committee;
use Modules\Management\Repositories\CommitteeRepository;
use Modules\Website\Repositories\Cache\AbstractCacheWebsiteDecorator;

class CacheCommitteeDecorator extends AbstractCacheWebsiteDecorator implements CommitteeRepository
{
    public function __construct(CommitteeRepository $repository)
    {
        parent::__construct($repository, 'committee', 'management');
    }

    public function findEnabledBySlug(string $slug): ?Committee
    {
        return $this->repository->findEnabledBySlug($slug);
    }

    public function options(): array
    {
        return $this->repository->options();
    }
}
