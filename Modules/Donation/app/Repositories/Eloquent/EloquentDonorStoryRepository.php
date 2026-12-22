<?php

namespace Modules\Donation\Repositories\Eloquent;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\Donation\Models\DonorStory;
use Modules\Donation\Repositories\DonorStoryRepository;
use Modules\Donation\Support\DonationSettings;
use Modules\Website\Repositories\Eloquent\AbstractWebsiteRepository;

class EloquentDonorStoryRepository extends AbstractWebsiteRepository implements DonorStoryRepository
{
    protected function moduleKey(): string
    {
        return 'donation';
    }

    protected function entityKey(): string
    {
        return 'donor_story';
    }

    protected function dateFields(): array
    {
        return ['donation_date'];
    }

    protected function extraFilters($request): array
    {
        $labels = 'donation::donor_story.labels.';
        $all = ['' => trans('donation::donation.labels.all')];
        $select = fn (string $name, array $options) => [
            'type' => 'select',
            'row' => 1,
            'name' => $name,
            'value' => $this->filterValue($request, $name),
            'select_options' => $all + $options,
            'options' => ['label' => trans($labels.$name), 'class' => 'custom-select'],
        ];

        return [
            [
                'type' => 'text',
                'name' => 'donor_name',
                'row' => 1,
                'value' => $this->filterValue($request, 'donor_name'),
                'options' => ['placeholder' => trans($labels.'donor_name'), 'class' => 'form-control'],
            ],
            $select('source', [
                config('donation.story_sources.website') => trans('donation::donor_story.sources.website'),
                config('donation.story_sources.manual') => trans('donation::donor_story.sources.manual'),
            ]),
            $select('is_featured', [config('core.yes') => trans('core::core.labels.yes'), config('core.no') => trans('core::core.labels.no')]),
            [
                'type' => 'date_range',
                'name' => ['date_from', 'date_to'],
                'row' => 2,
                'value' => [
                    'date_from' => $this->filterValue($request, 'date_from'),
                    'date_to' => $this->filterValue($request, 'date_to'),
                ],
                'options' => [
                    'date_from' => ['label' => trans($labels.'donation_date'), 'placeholder' => trans('core::core.labels.from'), 'class' => 'form-control'],
                    'date_to' => ['placeholder' => trans('core::core.labels.to'), 'class' => 'form-control'],
                ],
            ],
        ];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        $name = $this->filterValue($request, 'donor_name');
        if ($name !== null) {
            $collection->where('donor_name', 'like', '%'.addcslashes($name, '%_\\').'%');
        }
        if ($source = $this->filterValue($request, 'source')) {
            $collection->where('source', $source);
        }
        if ($featured = $this->filterValue($request, 'is_featured')) {
            $collection->where('is_featured', $featured);
        }
        if ($from = $this->filterDate($request, 'date_from')) {
            $collection->whereDate('donation_date', '>=', $from);
        }
        if ($to = $this->filterDate($request, 'date_to')) {
            $collection->whereDate('donation_date', '<=', $to);
        }
    }

    public function forWall(?int $limit = null): Collection
    {
        $limit ??= (int) DonationSettings::get('donor_wall_count');

        // One cached list, long enough for any caller; emptied by every change to a story.
        // Plain rows, not models: a file or database cache gives objects back unreadable
        // (cache.serializable_classes is false).
        $rows = Cache::get('donation.wall');

        if (! is_array($rows)) {
            $rows = DonorStory::query()->forWall()->limit(60)->get()->map->getAttributes()->all();
            Cache::forever('donation.wall', $rows);
        }

        return DonorStory::hydrate(array_slice($rows, 0, max(0, $limit)));
    }

    public function paginatePublic(int $perPage = 12): LengthAwarePaginator
    {
        return DonorStory::query()->forWall()->paginate($perPage);
    }

    public function create($data, $ignoreFields = [])
    {
        return $this->forgetWall(parent::create($data, $ignoreFields));
    }

    public function update($model, $data, $ignoreFields = [], $orderBy = false)
    {
        return $this->forgetWall(parent::update($model, $data, $ignoreFields, $orderBy));
    }

    public function deleteRecord($request, $imageRemoveParams = '')
    {
        return $this->forgetWall(parent::deleteRecord($request, $imageRemoveParams));
    }

    public function destroyMultiple($request, $removeFile = false, $notDeleteIds = [])
    {
        return $this->forgetWall(parent::destroyMultiple($request, $removeFile, $notDeleteIds));
    }

    public function reorder(array $orderedIds, array $scope = []): void
    {
        parent::reorder($orderedIds, $scope);
        Cache::forget('donation.wall');
    }

    private function forgetWall(mixed $result): mixed
    {
        Cache::forget('donation.wall');

        return $result;
    }
}
