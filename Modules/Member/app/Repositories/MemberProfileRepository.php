<?php

namespace Modules\Member\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Core\Repositories\BaseRepository;

interface MemberProfileRepository extends BaseRepository
{
    /**
     * The grid query (profile joined to customer) narrowed by the request's filters.
     */
    public function filter(Request $request): Builder;

    public function getFilters(Request $request): array;

    /**
     * Members whose account was created on or after this date (Y-m-d).
     */
    public function countRegisteredSince(string $date): int;
}
