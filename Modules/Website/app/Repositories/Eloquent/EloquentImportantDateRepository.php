<?php

namespace Modules\Website\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Website\Repositories\ImportantDateRepository;

class EloquentImportantDateRepository extends AbstractWebsiteRepository implements ImportantDateRepository
{
    protected function entityKey(): string
    {
        return 'important_date';
    }

    protected function extraFilters($request): array
    {
        return [[
            'type' => 'text',
            'name' => 'title',
            'row' => 1,
            'value' => $this->filterValue($request, 'title'),
            'options' => ['placeholder' => trans('website::important_date.labels.title'), 'class' => 'form-control'],
        ]];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        $title = $this->filterValue($request, 'title');
        if ($title !== null) {
            $collection->where('title', 'LIKE', "%{$title}%");
        }
    }

    protected function dateFields(): array
    {
        return ['event_date'];
    }

    public function forHome(): Collection
    {
        return $this->model->newQuery()->enabled()->ordered()->get();
    }
}
