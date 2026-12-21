<?php

namespace Modules\Website\Repositories\Cache;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Core\Repositories\Cache\BaseCacheDecorator;
use Modules\Website\Repositories\WebsiteEntityRepository;

/**
 * Pass-through for the grid methods (a per-user, per-filter result is not worth caching, and a
 * query Builder cannot be serialised) plus a flush after every reorder.
 */
abstract class AbstractCacheWebsiteDecorator extends BaseCacheDecorator implements WebsiteEntityRepository
{
    /**
     * @param  WebsiteEntityRepository  $repository
     */
    public function __construct($repository, string $configKey, string $moduleKey = 'website')
    {
        parent::__construct();
        $this->entityName = config($moduleKey.'.'.$configKey.'.name');
        $this->repository = $repository;
    }

    public function getFilters($request)
    {
        return $this->repository->getFilters($request);
    }

    public function pagination($request)
    {
        return $this->repository->pagination($request);
    }

    public function filter($request): Builder
    {
        return $this->repository->filter($request);
    }

    public function sortList(): Collection
    {
        return $this->repository->sortList();
    }

    public function reorder(array $orderedIds, array $scope = []): void
    {
        $this->repository->reorder($orderedIds, $scope);
        $this->flushCacheFor($this->entityName);
    }
}
