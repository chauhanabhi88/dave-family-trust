<?php

namespace Modules\Website\Repositories\Cache;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Website\Repositories\StudentAchievementRepository;

class CacheStudentAchievementDecorator extends AbstractCacheWebsiteDecorator implements StudentAchievementRepository
{
    public function __construct(StudentAchievementRepository $repository)
    {
        parent::__construct($repository, 'student_corner');
    }

    public function forHome(int $limit): Collection
    {
        return $this->remember(fn () => $this->repository->forHome($limit));
    }

    public function paginatePublic(int $perPage, ?int $category = null, ?int $year = null): LengthAwarePaginator
    {
        // A paginator depends on the request's page and query string: not cached.
        return $this->repository->paginatePublic($perPage, $category, $year);
    }

    public function yearsWithEntries(): array
    {
        return $this->remember(fn () => $this->repository->yearsWithEntries());
    }
}
