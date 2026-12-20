<?php

namespace Modules\Website\Repositories\Eloquent;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Website\Repositories\StudentAchievementRepository;

class EloquentStudentAchievementRepository extends AbstractWebsiteRepository implements StudentAchievementRepository
{
    protected function entityKey(): string
    {
        return 'student_corner';
    }

    protected function extraFilters($request): array
    {
        $categories = ['' => ' -- '.trans('core::core.labels.select').' -- '];
        foreach (config('website.achievement_categories') as $id => $key) {
            $categories[$id] = trans('website::student_corner.categories.'.$key);
        }

        $years = ['' => ' -- '.trans('core::core.labels.select').' -- '];
        foreach ($this->allYears() as $year) {
            $years[$year] = (string) $year;
        }

        return [
            [
                'type' => 'text',
                'name' => 'student_name',
                'row' => 1,
                'value' => $this->filterValue($request, 'student_name'),
                'options' => ['placeholder' => trans('website::student_corner.labels.student_name'), 'class' => 'form-control'],
            ],
            [
                'type' => 'select',
                'name' => 'category',
                'row' => 2,
                'value' => $this->filterValue($request, 'category'),
                'select_options' => $categories,
                'options' => ['label' => trans('website::student_corner.labels.category'), 'class' => 'custom-select'],
            ],
            [
                'type' => 'select',
                'name' => 'year',
                'row' => 2,
                'value' => $this->filterValue($request, 'year'),
                'select_options' => $years,
                'options' => ['label' => trans('website::student_corner.labels.year'), 'class' => 'custom-select'],
            ],
            [
                'type' => 'select',
                'name' => 'guardian_consent',
                'row' => 2,
                'value' => $this->filterValue($request, 'guardian_consent'),
                'select_options' => $this->getYesNoOptions(true),
                'options' => ['label' => trans('website::student_corner.labels.guardian_consent'), 'class' => 'custom-select'],
            ],
        ];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        $name = $this->filterValue($request, 'student_name');
        if ($name !== null) {
            $collection->where('student_name', 'LIKE', "%{$name}%");
        }

        $category = $this->filterValue($request, 'category');
        if ($category !== null) {
            $collection->where('category', $category);
        }

        $year = $this->filterValue($request, 'year');
        if ($year !== null) {
            $collection->whereYear('achievement_date', (int) $year);
        }

        $consent = $this->filterValue($request, 'guardian_consent');
        if ($consent !== null) {
            $collection->where('guardian_consent', $consent);
        }
    }

    protected function dateFields(): array
    {
        return ['achievement_date'];
    }

    public function forHome(int $limit): Collection
    {
        return $this->model->newQuery()->forHome()->limit(max(0, $limit))->get();
    }

    public function paginatePublic(int $perPage, ?int $category = null, ?int $year = null): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->published()
            ->when($category, fn (Builder $query) => $query->where('category', $category))
            ->when($year, fn (Builder $query) => $query->whereYear('achievement_date', $year))
            ->orderByDesc('achievement_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function yearsWithEntries(): array
    {
        return $this->model->newQuery()
            ->published()
            ->orderByDesc('achievement_date')
            ->pluck('achievement_date')
            ->map(fn ($date) => (int) $date->format('Y'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Years of every entry, published or not, for the admin filter.
     *
     * @return list<int>
     */
    protected function allYears(): array
    {
        return $this->model->newQuery()
            ->orderByDesc('achievement_date')
            ->pluck('achievement_date')
            ->map(fn ($date) => (int) $date->format('Y'))
            ->unique()
            ->values()
            ->all();
    }
}
