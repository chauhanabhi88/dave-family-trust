<?php

namespace Modules\Website\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Website\Models\StudentAchievement;

interface StudentAchievementRepository extends WebsiteEntityRepository
{
    /**
     * Published, consented achievements flagged for the home page.
     *
     * @return Collection<int, StudentAchievement>
     */
    public function forHome(int $limit): Collection;

    /**
     * The public Student Corner listing, newest first, optionally filtered by category and year.
     */
    public function paginatePublic(int $perPage, ?int $category = null, ?int $year = null): LengthAwarePaginator;

    /**
     * Years that have at least one published achievement, newest first.
     *
     * @return list<int>
     */
    public function yearsWithEntries(): array;
}
