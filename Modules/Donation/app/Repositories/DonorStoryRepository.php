<?php

namespace Modules\Donation\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Donation\Models\DonorStory;
use Modules\Website\Repositories\WebsiteEntityRepository;

interface DonorStoryRepository extends WebsiteEntityRepository
{
    /**
     * Published stories for the home page: featured first. Null takes the number from the
     * Donor wall settings.
     *
     * @return Collection<int, DonorStory>
     */
    public function forWall(?int $limit = null): Collection;

    /**
     * @return LengthAwarePaginator<int, DonorStory>
     */
    public function paginatePublic(int $perPage = 12): LengthAwarePaginator;
}
