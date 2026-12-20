<?php

namespace Modules\Website\Repositories;

use Illuminate\Support\Collection;
use Modules\Website\Models\Advertisement;

interface AdvertisementRepository extends WebsiteEntityRepository
{
    /**
     * Advertisements running today, in display order, limited to $limit rows.
     *
     * @return Collection<int, Advertisement>
     */
    public function live(int $limit): Collection;
}
