<?php

namespace Modules\Member\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Core\Repositories\BaseRepository;

interface MemberChangeRequestRepository extends BaseRepository
{
    public function filter(Request $request): Builder;

    public function getFilters(Request $request): array;

    /**
     * Pending requests per type, never cached.
     *
     * @return array{registration: int, update: int}
     */
    public function countPendingByType(): array;

    /**
     * Pending registrations whose email address is not verified yet.
     */
    public function countUnverifiedRegistrations(): int;
}
