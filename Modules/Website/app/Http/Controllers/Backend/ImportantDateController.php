<?php

namespace Modules\Website\Http\Controllers\Backend;

use Modules\Website\Http\Requests\ImportantDate\CreateRequest;
use Modules\Website\Http\Requests\ImportantDate\UpdateRequest;
use Modules\Website\Repositories\ImportantDateRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

class ImportantDateController extends AbstractWebsiteController
{
    public function __construct(private ImportantDateRepository $repo)
    {
        parent::__construct();
    }

    protected function entityKey(): string
    {
        return 'important_date';
    }

    protected function repository(): WebsiteEntityRepository
    {
        return $this->repo;
    }

    protected function sortLabel($model): string
    {
        return $model->date_label.' — '.$model->title;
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
