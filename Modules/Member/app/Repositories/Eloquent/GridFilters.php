<?php

namespace Modules\Member\Repositories\Eloquent;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Session-backed filter values and filter field definitions shared by the two member grids.
 */
trait GridFilters
{
    abstract protected function entityName(): string;

    /**
     * The submitted value, else the one remembered for this grid, else the default.
     */
    protected function filterValue(Request $request, string $name, mixed $default = null): mixed
    {
        if ($request->has($name)) {
            $value = $request->input($name);
        } else {
            $remembered = getSessionFilter($this->entityName()) ?? [];
            $value = array_key_exists($name, $remembered) ? $remembered[$name] : $default;
        }

        return $value === '' ? null : $value;
    }

    /**
     * Parse a datepicker value (d-m-Y) into Y-m-d, or null when it is not a valid date.
     */
    protected function filterDate(Request $request, string $name): ?string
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

    /**
     * @param  array<string, string>  $sorts  grid column code => SQL column
     * @param  array{0: string, 1: string}  $default  code and direction
     */
    protected function sortAndPaginate(Builder $query, Request $request, array $sorts, array $default): LengthAwarePaginator
    {
        $name = $this->entityName();
        $perPage = $request->input('per_page') ?: (settings('core', 'default_per_page') ?: config('core.defaultPerPage'));

        $orderBy = (string) ($request->input('order_by') ?: getSessionFilter($name, 'order_by') ?: $default[0]);
        $dir = strtolower((string) ($request->input('dir') ?: getSessionFilter($name, 'dir') ?: $default[1]));

        if (! isset($sorts[$orderBy]) || ! in_array($dir, ['asc', 'desc'], true)) {
            [$orderBy, $dir] = $default;
        }

        updateSessionFilterPage($name, $query, $perPage);

        return $query->orderBy($sorts[$orderBy], $dir)->paginate($perPage, ['*'], 'page', getSessionFilter($name, 'page'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function textFilter(Request $request, string $name, string $label): array
    {
        return [
            'type' => 'text', 'row' => 1, 'name' => $name,
            'value' => $this->filterValue($request, $name),
            'options' => ['placeholder' => $label, 'class' => 'form-control'],
        ];
    }

    /**
     * @param  array<int|string, string>  $options
     * @return array<string, mixed>
     */
    protected function selectFilter(Request $request, string $name, string $label, array $options, mixed $default = null): array
    {
        return [
            'type' => 'select', 'row' => 2, 'name' => $name,
            'value' => $this->filterValue($request, $name, $default),
            'select_options' => ['' => trans('member::member.form.select')] + $options,
            'options' => ['label' => $label, 'class' => 'custom-select'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function dateRangeFilter(Request $request, string $from, string $to, string $label): array
    {
        return [
            'type' => 'date_range', 'row' => 2, 'name' => [$from, $to],
            'value' => [$from => $this->filterValue($request, $from), $to => $this->filterValue($request, $to)],
            'options' => [
                $from => ['label' => $label, 'placeholder' => trans('core::core.labels.from'), 'class' => 'form-control'],
                $to => ['placeholder' => trans('core::core.labels.to'), 'class' => 'form-control'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function actionFilter(): array
    {
        return [
            'type' => 'action', 'class' => 'col-action', 'row' => 3,
            'buttons' => [
                'submit' => [
                    'name' => 'search', 'type' => 'submit', 'onclick' => 'searchFilter(); return false;',
                    'class' => 'btn btn-primary btn-fw', 'title' => trans('core::core.buttons.search'),
                ],
                'reset' => [
                    'name' => 'reset', 'type' => 'button',
                    'onclick' => "window.location.href= '".route('admin.reset_filter', updateUrlParams([$this->entityName()]))."'",
                    'class' => 'btn btn-secondary btn-fw', 'title' => trans('core::core.buttons.reset'),
                ],
            ],
        ];
    }

    protected function like(string $value): string
    {
        return '%'.addcslashes($value, '%_\\').'%';
    }
}
