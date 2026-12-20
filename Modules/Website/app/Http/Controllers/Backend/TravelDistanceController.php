<?php

namespace Modules\Website\Http\Controllers\Backend;

use Modules\Website\Http\Requests\TravelDistance\CreateRequest;
use Modules\Website\Http\Requests\TravelDistance\UpdateRequest;
use Modules\Website\Repositories\TravelDistanceRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

class TravelDistanceController extends AbstractWebsiteController
{
    public function __construct(private TravelDistanceRepository $repo)
    {
        parent::__construct();
    }

    protected function entityKey(): string
    {
        return 'travel_distance';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return $model->city.' ('.$model->distance_km.' km)';
    }

    public function store(CreateRequest $request)
    {
        return $this->storeEntity($request);
    }

    public function update(UpdateRequest $request)
    {
        return $this->updateEntity($request);
    }
}
