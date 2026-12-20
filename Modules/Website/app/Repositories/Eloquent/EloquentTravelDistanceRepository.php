<?php

namespace Modules\Website\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Website\Repositories\TravelDistanceRepository;

class EloquentTravelDistanceRepository extends AbstractWebsiteRepository implements TravelDistanceRepository
{
    protected function entityKey(): string
    {
        return 'travel_distance';
    }

    protected function extraFilters($request): array
    {
        return [[
            'type' => 'text',
            'name' => 'city',
            'row' => 1,
            'value' => $this->filterValue($request, 'city'),
            'options' => ['placeholder' => trans('website::travel_distance.labels.city'), 'class' => 'form-control'],
        ]];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        $city = $this->filterValue($request, 'city');
        if ($city !== null) {
            $collection->where('city', 'LIKE', "%{$city}%");
        }
    }

    public function forContactPage(): Collection
    {
        return $this->model->newQuery()->enabled()->ordered()->get();
    }
}
