<?php

namespace Modules\Management\Repositories;

use Modules\Management\Models\Committee;
use Modules\Website\Repositories\WebsiteEntityRepository;

interface CommitteeRepository extends WebsiteEntityRepository
{
    /**
     * An enabled, not deleted committee with its enabled members in order.
     */
    public function findEnabledBySlug(string $slug): ?Committee;

    /**
     * Every committee that is not deleted, for select boxes.
     *
     * @return array<int, string> id => name, in display order
     */
    public function options(): array;
}
