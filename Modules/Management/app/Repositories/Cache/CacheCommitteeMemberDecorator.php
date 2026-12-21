<?php

namespace Modules\Management\Repositories\Cache;

use Illuminate\Support\Collection;
use Modules\Management\Repositories\CommitteeMemberRepository;
use Modules\Website\Repositories\Cache\AbstractCacheWebsiteDecorator;

class CacheCommitteeMemberDecorator extends AbstractCacheWebsiteDecorator implements CommitteeMemberRepository
{
    public function __construct(CommitteeMemberRepository $repository)
    {
        parent::__construct($repository, 'committee_member', 'management');
    }

    public function sortListFor(int $committeeId): Collection
    {
        return $this->repository->sortListFor($committeeId);
    }
}
