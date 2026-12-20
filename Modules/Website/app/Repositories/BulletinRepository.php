<?php

namespace Modules\Website\Repositories;

use Illuminate\Support\Collection;
use Modules\Website\Models\Bulletin;

interface BulletinRepository extends WebsiteEntityRepository
{
    /**
     * Enabled bulletins flagged for the home page, limited to $limit rows.
     *
     * @return Collection<int, Bulletin>
     */
    public function forHome(int $limit): Collection;
}
