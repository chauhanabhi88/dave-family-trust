<?php

namespace Modules\Management\Repositories;

use Illuminate\Support\Collection;
use Modules\Management\Models\CommitteeMember;
use Modules\Website\Repositories\WebsiteEntityRepository;

interface CommitteeMemberRepository extends WebsiteEntityRepository
{
    /**
     * One committee's members in display order, for the sort page.
     *
     * @return Collection<int, CommitteeMember>
     */
    public function sortListFor(int $committeeId): Collection;
}
