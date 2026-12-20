<?php

namespace Modules\Website\Repositories\Cache;

use Illuminate\Support\Collection;
use Modules\Website\Repositories\TravelDistanceRepository;

class CacheTravelDistanceDecorator extends AbstractCacheWebsiteDecorator implements TravelDistanceRepository
{
    public function __construct(TravelDistanceRepository $repository)
    {
        parent::__construct($repository, 'travel_distance');
    }

    public function forContactPage(): Collection
    {
        return $this->remember(fn () => $this->repository->forContactPage());
    }
}
