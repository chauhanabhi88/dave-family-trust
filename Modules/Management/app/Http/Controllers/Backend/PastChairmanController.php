<?php

namespace Modules\Management\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Modules\Management\Http\Requests\PastChairman\CreateRequest;
use Modules\Management\Http\Requests\PastChairman\UpdateRequest;
use Modules\Management\Repositories\PastChairmanRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

class PastChairmanController extends AbstractManagementController
{
    public function __construct(private PastChairmanRepository $repo)
    {
        parent::__construct();
    }

    protected function entityKey(): string
    {
        return 'past_chairman';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return $model->name.' — '.$model->designation;
    }

    protected function prepareData(Request $request, array $data, $model = null): array
    {
        return $this->handlePhoto($request, parent::prepareData($request, $data, $model), 'management/past-chairmen');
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
