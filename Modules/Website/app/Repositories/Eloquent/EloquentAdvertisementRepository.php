<?php

namespace Modules\Website\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Website\Models\Advertisement;
use Modules\Website\Repositories\AdvertisementRepository;

class EloquentAdvertisementRepository extends AbstractWebsiteRepository implements AdvertisementRepository
{
    protected function entityKey(): string
    {
        return 'advertisement';
    }

    protected function extraFilters($request): array
    {
        $states = ['' => ' -- '.trans('core::core.labels.select').' -- '];
        foreach ([Advertisement::LIVE, Advertisement::SCHEDULED, Advertisement::EXPIRED] as $state) {
            $states[$state] = trans('website::advertisement.states.'.$state);
        }

        return [
            [
                'type' => 'text',
                'name' => 'title',
                'row' => 1,
                'value' => $this->filterValue($request, 'title'),
                'options' => ['placeholder' => trans('website::advertisement.labels.title'), 'class' => 'form-control'],
            ],
            [
                'type' => 'select',
                'name' => 'live_state',
                'row' => 2,
                'value' => $this->filterValue($request, 'live_state'),
                'select_options' => $states,
                'options' => ['label' => trans('website::advertisement.labels.live_state'), 'class' => 'custom-select'],
            ],
        ];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        $title = $this->filterValue($request, 'title');
        if ($title !== null) {
            $collection->where('title', 'LIKE', "%{$title}%");
        }

        $today = Advertisement::today();
        match ($this->filterValue($request, 'live_state')) {
            Advertisement::LIVE => $collection->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today),
            Advertisement::SCHEDULED => $collection->whereDate('start_date', '>', $today),
            Advertisement::EXPIRED => $collection->whereDate('end_date', '<', $today),
            default => null,
        };
    }

    protected function dateFields(): array
    {
        return ['start_date', 'end_date'];
    }

    public function live(int $limit): Collection
    {
        return $this->model->newQuery()->live()->ordered()->limit(max(0, $limit))->get();
    }
}
