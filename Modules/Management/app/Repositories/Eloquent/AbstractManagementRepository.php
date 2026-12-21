<?php

namespace Modules\Management\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Website\Repositories\Eloquent\AbstractWebsiteRepository;

/**
 * The Website grid behaviour, reading the Management config, with the name filter every
 * Management list has.
 */
abstract class AbstractManagementRepository extends AbstractWebsiteRepository
{
    protected function moduleKey(): string
    {
        return 'management';
    }

    protected function extraFilters($request): array
    {
        return [
            [
                'type' => 'text',
                'name' => 'name',
                'row' => 1,
                'value' => $this->filterValue($request, 'name'),
                'options' => ['placeholder' => trans('management::'.$this->entityKey().'.labels.name'), 'class' => 'form-control'],
            ],
        ];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        $name = $this->filterValue($request, 'name');
        if ($name !== null) {
            $collection->where($this->model->getTable().'.name', 'LIKE', "%{$name}%");
        }
    }

    public function listEnabled(): Collection
    {
        return $this->model->newQuery()->enabled()->ordered()->get();
    }
}
