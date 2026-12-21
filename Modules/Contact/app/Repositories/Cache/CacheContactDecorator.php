<?php

namespace Modules\Contact\Repositories\Cache;

use Modules\Contact\Repositories\ContactRepository;
use Modules\Core\Repositories\Cache\BaseCacheDecorator;

class CacheContactDecorator extends BaseCacheDecorator implements ContactRepository
{
    public function __construct(ContactRepository $contact)
    {
        parent::__construct();
        $this->entityName = \config('contact.name');
        $this->repository = $contact;
    }

    public function sortColumns()
    {
        return $this->repository->sortColumns();
    }

    public function getFilters($request)
    {
        return $this->repository->getFilters($request);
    }

    public function pagination($request, array $scope = [])
    {
        // Not cached: a per-user, per-filter grid result is written far more
        // often than it is read (see BaseCacheDecorator::paginate()).
        return $this->repository->pagination($request, $scope);
    }

    public function filter($request, array $scope = [])
    {
        // Not cached: returns an unexecuted Builder, which cannot be
        // serialised (see BaseCacheDecorator::allWithBuilder()).
        return $this->repository->filter($request, $scope);
    }

    public function export($request, array $scope = [])
    {
        return $this->repository->export($request, $scope);
    }

    public function markRead(array $ids, bool $read, int $adminId, ?int $type = null): int
    {
        return $this->repository->markRead($ids, $read, $adminId, $type);
    }

    public function countUnread(int $type): int
    {
        return $this->repository->countUnread($type);
    }

    public function destroyScoped($request, array $scope): int
    {
        return $this->repository->destroyScoped($request, $scope);
    }
}
