<?php

namespace Modules\Management\Repositories;

use Illuminate\Support\Collection;
use Modules\Management\Models\Trustee;
use Modules\Website\Repositories\WebsiteEntityRepository;

interface TrusteeRepository extends WebsiteEntityRepository
{
    /**
     * Enabled trustees in display order.
     *
     * @return Collection<int, Trustee>
     */
    public function listEnabled(): Collection;

    /**
     * Enabled trustees flagged "show on home", in display order.
     *
     * @return Collection<int, Trustee>
     */
    public function forHome(int $limit = 2): Collection;
}
