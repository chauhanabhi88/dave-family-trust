<?php

namespace Modules\Donation\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Core\Repositories\BaseRepository;
use Modules\Donation\Models\Donation;

/**
 * Admin reads over donations. Money records are written only by the actions.
 */
interface DonationRepository extends BaseRepository
{
    /**
     * @return list<array<string, mixed>>
     */
    public function getFilters($request): array;

    public function filter($request): Builder;

    public function pagination($request);

    /**
     * Figures for the strip above the grid: the filtered verified donations, and everything
     * still waiting.
     *
     * @return array{verified_count: int, verified_amount: float, pending_count: int}
     */
    public function totalsFor($request): array;

    /**
     * Every donation matching the grid filters, newest first.
     *
     * @return Collection<int, Donation>
     */
    public function exportRows($request): Collection;

    /**
     * Never cached: the sidebar and dashboard must show what is waiting now.
     */
    public function countPending(): int;

    /**
     * Verified donations: today and this month by the day they were verified (Indian time), the
     * financial year by payment date. A refunded donation is not counted.
     *
     * @return array<string, array{count: int, amount: float}> keys today, month, year
     */
    public function dashboardFigures(): array;

    /**
     * @return Collection<int, Donation>
     */
    public function recentVerified(int $limit = 10): Collection;

    /**
     * The newest donations awaiting verification, oldest of them first. Never cached.
     *
     * @return Collection<int, Donation>
     */
    public function latestPending(int $limit = 5): Collection;
}
