<?php

namespace Modules\Management\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Management\Repositories\TrusteeRepository;

class EloquentTrusteeRepository extends AbstractManagementRepository implements TrusteeRepository
{
    protected function entityKey(): string
    {
        return 'trustee';
    }

    protected function extraFilters($request): array
    {
        return [
            ...parent::extraFilters($request),
            [
                'type' => 'select',
                'name' => 'show_on_home',
                'row' => 2,
                'value' => $this->filterValue($request, 'show_on_home'),
                'select_options' => $this->getYesNoOptions(true),
                'options' => ['label' => trans('management::trustee.labels.show_on_home'), 'class' => 'custom-select'],
            ],
        ];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        parent::applyFilters($collection, $request);

        $onHome = $this->filterValue($request, 'show_on_home');
        if ($onHome !== null) {
            $collection->where('show_on_home', $onHome);
        }
    }

    public function forHome(int $limit = 2): Collection
    {
        return $this->model->newQuery()->enabled()->onHome()->ordered()->limit(max(0, $limit))->get();
    }
}
