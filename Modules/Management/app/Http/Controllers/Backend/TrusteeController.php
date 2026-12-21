<?php

namespace Modules\Management\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Modules\Management\Http\Requests\Trustee\CreateRequest;
use Modules\Management\Http\Requests\Trustee\UpdateRequest;
use Modules\Management\Repositories\TrusteeRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

class TrusteeController extends AbstractManagementController
{
    public function __construct(private TrusteeRepository $repo)
    {
        parent::__construct();
    }

    protected function entityKey(): string
    {
        return 'trustee';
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
        return $this->handlePhoto($request, parent::prepareData($request, $data, $model), 'management/trustees');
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
