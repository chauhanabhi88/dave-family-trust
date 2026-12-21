<?php

namespace Modules\Management\Repositories;

use Illuminate\Support\Collection;
use Modules\Management\Models\PastChairman;
use Modules\Website\Repositories\WebsiteEntityRepository;

interface PastChairmanRepository extends WebsiteEntityRepository
{
    /**
     * Enabled past chairmen in display order.
     *
     * @return Collection<int, PastChairman>
     */
    public function listEnabled(): Collection;
}
