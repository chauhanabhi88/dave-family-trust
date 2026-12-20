<?php

namespace Modules\Website\Repositories;

use Illuminate\Support\Collection;
use Modules\Website\Models\TravelDistance;

interface TravelDistanceRepository extends WebsiteEntityRepository
{
    /**
     * Enabled distances in display order, for the Contact page.
     *
     * @return Collection<int, TravelDistance>
     */
    public function forContactPage(): Collection;
}
