<?php

namespace Modules\Donation\Repositories\Cache;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Core\Repositories\Cache\BaseCacheDecorator;
use Modules\Donation\Repositories\DonationRepository;

/**
 * Everything passes through: grid results are per admin, and money figures must be current.
 * The dashboard figures keep their own short cache.
 */
class CacheDonationDecorator extends BaseCacheDecorator implements DonationRepository
{
    public function __construct(DonationRepository $repository)
    {
        parent::__construct();
        $this->entityName = config('donation.donation.name');
        $this->repository = $repository;
    }

    public function getFilters($request): array
    {
        return $this->repository->getFilters($request);
    }

    public function filter($request): Builder
    {
        return $this->repository->filter($request);
    }

    public function pagination($request)
    {
        return $this->repository->pagination($request);
    }

    public function totalsFor($request): array
    {
        return $this->repository->totalsFor($request);
    }

    public function exportRows($request): Collection
    {
        return $this->repository->exportRows($request);
    }

    public function countPending(): int
    {
        return $this->repository->countPending();
    }

    public function dashboardFigures(): array
    {
        return $this->repository->dashboardFigures();
    }

    public function recentVerified(int $limit = 10): Collection
    {
        return $this->repository->recentVerified($limit);
    }

    public function latestPending(int $limit = 5): Collection
    {
        return $this->repository->latestPending($limit);
    }
}
