<?php

namespace Modules\Website\Repositories;

use Illuminate\Support\Collection;
use Modules\Website\Models\ImportantDate;

interface ImportantDateRepository extends WebsiteEntityRepository
{
    /**
     * Enabled important dates in display order, for the home page.
     *
     * @return Collection<int, ImportantDate>
     */
    public function forHome(): Collection;
}
