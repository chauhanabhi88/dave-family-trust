<?php

namespace Modules\Website\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Website\Repositories\BulletinRepository;

class EloquentBulletinRepository extends AbstractWebsiteRepository implements BulletinRepository
{
    protected function entityKey(): string
    {
        return 'bulletin';
    }

    protected function extraFilters($request): array
    {
        $types = ['' => ' -- '.trans('core::core.labels.select').' -- '];
        foreach (config('website.bulletin_types') as $id => $key) {
            $types[$id] = trans('website::bulletin.types.'.$key);
        }

        $name = $this->entityName();

        return [
            [
                'type' => 'text',
                'name' => 'title',
                'row' => 1,
                'value' => $this->filterValue($request, 'title'),
                'options' => ['placeholder' => trans('website::bulletin.labels.title'), 'class' => 'form-control'],
            ],
            [
                'type' => 'select',
                'name' => 'type',
                'row' => 2,
                'value' => $this->filterValue($request, 'type'),
                'select_options' => $types,
                'options' => ['label' => trans('website::bulletin.labels.type'), 'class' => 'custom-select'],
            ],
            [
                'type' => 'date_range',
                'name' => ['publish_from', 'publish_to'],
                'row' => 2,
                'value' => [
                    'publish_from' => $request->get('publish_from', getSessionFilter($name, 'publish_from')),
                    'publish_to' => $request->get('publish_to', getSessionFilter($name, 'publish_to')),
                ],
                'options' => [
                    'publish_from' => ['label' => trans('website::bulletin.labels.publish_date'), 'placeholder' => trans('core::core.labels.from'), 'class' => 'form-control'],
                    'publish_to' => ['placeholder' => trans('core::core.labels.to'), 'class' => 'form-control'],
                ],
            ],
        ];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        $title = $this->filterValue($request, 'title');
        if ($title !== null) {
            $collection->where('title', 'LIKE', "%{$title}%");
        }

        $type = $this->filterValue($request, 'type');
        if ($type !== null) {
            $collection->where('type', $type);
        }

        if ($from = $this->filterDate($request, 'publish_from')) {
            $collection->whereDate('publish_date', '>=', $from);
        }

        if ($to = $this->filterDate($request, 'publish_to')) {
            $collection->whereDate('publish_date', '<=', $to);
        }
    }

    protected function dateFields(): array
    {
        return ['publish_date'];
    }

    public function forHome(int $limit): Collection
    {
        return $this->model->newQuery()->forHome()->limit(max(0, $limit))->get();
    }
}
