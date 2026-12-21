<?php

namespace Modules\Website\Repositories\Eloquent;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Repositories\Concerns\Reorderable;
use Modules\Core\Repositories\Eloquent\EloquentBaseRepository;
use Modules\Website\Repositories\WebsiteEntityRepository;

/**
 * Shared grid behaviour for the Website admin entities: the id range and status filters,
 * session-backed filter state, pagination and drag-and-drop ordering. A concrete repository
 * names its config key and adds its own filters.
 */
abstract class AbstractWebsiteRepository extends EloquentBaseRepository implements WebsiteEntityRepository
{
    use Reorderable {
        reorder as protected reorderRows;
    }

    /**
     * Key of this entity's block in config/config.php (e.g. `important_date`).
     */
    abstract protected function entityKey(): string;

    /**
     * Filters specific to the entity, placed between the id range and the status filter.
     *
     * @return list<array<string, mixed>>
     */
    protected function extraFilters($request): array
    {
        return [];
    }

    /**
     * Narrow the grid query with the entity's own filters.
     */
    protected function applyFilters(Builder $collection, $request): void {}

    /**
     * Columns whose form value arrives as a datepicker string (d-m-Y) and is stored as Y-m-d.
     *
     * @return list<string>
     */
    protected function dateFields(): array
    {
        return [];
    }

    /**
     * Module whose config holds this entity's block. Other modules that reuse the grid behaviour
     * override it.
     */
    protected function moduleKey(): string
    {
        return 'website';
    }

    protected function entityName(): string
    {
        return (string) config($this->moduleKey().'.'.$this->entityKey().'.name');
    }

    protected function filterValue($request, string $name)
    {
        $value = $request->get($name, getSessionFilter($this->entityName(), $name));

        return $value === '' ? null : $value;
    }

    /**
     * Parse a datepicker value (d-m-Y) into Y-m-d, or null when it is not a valid date.
     */
    protected function filterDate($request, string $name): ?string
    {
        $value = $this->filterValue($request, $name);
        if ($value === null) {
            return null;
        }

        try {
            return Carbon::createFromFormat(config('core.encrypt.php_datepicker_format'), $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    public function getFilters($request)
    {
        $name = $this->entityName();

        $fields = [
            [
                'type' => 'number_range',
                'name' => ['from', 'to'],
                'row' => 1,
                'value' => [
                    'from' => $request->get('from', getSessionFilter($name, 'from')),
                    'to' => $request->get('to', getSessionFilter($name, 'to')),
                ],
                'options' => [
                    'from' => ['label' => trans('core::core.labels.id'), 'placeholder' => trans('core::core.labels.from'), 'class' => 'form-control'],
                    'to' => ['placeholder' => trans('core::core.labels.to'), 'class' => 'form-control'],
                ],
            ],
        ];

        foreach ($this->extraFilters($request) as $filter) {
            $fields[] = $filter;
        }

        $fields[] = [
            'type' => 'select',
            'row' => 2,
            'name' => 'status',
            'value' => $request->get('status', getSessionFilter($name, 'status')),
            'select_options' => $this->getStatusOptions(true),
            'options' => ['label' => trans('core::core.labels.status'), 'class' => 'custom-select'],
        ];

        $fields[] = [
            'type' => 'action',
            'class' => 'col-action',
            'row' => 3,
            'buttons' => [
                'submit' => [
                    'name' => 'search',
                    'type' => 'submit',
                    'onclick' => 'searchFilter(); return false;',
                    'class' => 'btn btn-primary btn-fw',
                    'title' => trans('core::core.buttons.search'),
                ],
                'reset' => [
                    'name' => 'reset',
                    'type' => 'button',
                    'onclick' => "window.location.href= '".route('admin.reset_filter', updateUrlParams([$name]))."'",
                    'class' => 'btn btn-secondary btn-fw',
                    'title' => trans('core::core.buttons.reset'),
                ],
            ],
        ];

        return $fields;
    }

    public function filter($request): Builder
    {
        $table = $this->model->getTable();
        $name = $this->entityName();
        $collection = $this->allWithBuilder();

        $from = $request->get('from', getSessionFilter($name, 'from'));
        if ($from !== null && $from !== '') {
            $collection->where("{$table}.id", '>=', $from);
        }

        $to = $request->get('to', getSessionFilter($name, 'to'));
        if ($to !== null && $to !== '') {
            $collection->where("{$table}.id", '<=', $to);
        }

        $status = $this->filterValue($request, 'status');
        if ($status !== null) {
            $collection->where("{$table}.status", $status);
        }

        $this->applyFilters($collection, $request);

        return $collection;
    }

    public function pagination($request)
    {
        $name = $this->entityName();
        $table = $this->model->getTable();
        $perPage = $request->get('per_page', settings('core', 'default_per_page'));
        if (empty($perPage)) {
            $perPage = config('core.defaultPerPage');
        }

        $orderBy = $request->get('order_by', getSessionFilter($name, 'order_by') ?: 'id');
        $dir = $request->get('dir', getSessionFilter($name, 'dir') ?: 'desc');
        if (! in_array(strtolower((string) $dir), ['asc', 'desc'], true) || ! Schema::hasColumn($table, (string) $orderBy)) {
            $orderBy = 'id';
            $dir = 'desc';
        }

        $collection = $this->filter($request);
        updateSessionFilterPage($name, $collection, $perPage);
        $collection->orderBy("{$table}.{$orderBy}", $dir);

        return $collection->paginate($perPage, ['*'], 'page', getSessionFilter($name, 'page'));
    }

    /**
     * Every row in display order, for the sort page.
     */
    public function sortList(): Collection
    {
        return $this->model->newQuery()->ordered()->get();
    }

    /**
     * Save the new order and drop the entity's cached reads.
     *
     * @param  array<int, int|string>  $orderedIds
     */
    public function reorder(array $orderedIds, array $scope = []): void
    {
        $this->reorderRows($orderedIds, $scope);
        $this->flushCacheFor($this->entityName());
    }

    public function create($data, $ignoreFields = [])
    {
        return parent::create($this->convertDates($data), $ignoreFields);
    }

    public function update($model, $data, $ignoreFields = [], $orderBy = false)
    {
        return parent::update($model, $this->convertDates($data), $ignoreFields, $orderBy);
    }

    /**
     * Convert the date columns that are present in $data. A partial update (a status toggle)
     * leaves the others untouched.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function convertDates(array $data): array
    {
        foreach ($this->dateFields() as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = $this->toDbDate($data[$field]);
            }
        }

        return $data;
    }

    /**
     * Convert a datepicker value (d-m-Y) to Y-m-d for storage; null or blank stays null.
     */
    protected function toDbDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::createFromFormat(config('core.encrypt.php_datepicker_format'), $value)->toDateString();
    }
}
