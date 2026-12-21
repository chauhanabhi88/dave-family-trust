<?php

namespace Modules\Management\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Management\Models\Committee;
use Modules\Management\Repositories\CommitteeMemberRepository;

/**
 * Members of a soft-deleted committee are hidden with it, so every list here goes through a
 * committee that still exists.
 */
class EloquentCommitteeMemberRepository extends AbstractManagementRepository implements CommitteeMemberRepository
{
    protected function entityKey(): string
    {
        return 'committee_member';
    }

    protected function extraFilters($request): array
    {
        $committees = Committee::query()->ordered()->pluck('name', 'id')->all();

        return [
            [
                'type' => 'select',
                'name' => 'committee_id',
                'row' => 2,
                'value' => $this->filterValue($request, 'committee_id'),
                'select_options' => ['' => ' -- '.trans('core::core.labels.select').' -- '] + $committees,
                'options' => ['label' => trans('management::committee_member.labels.committee'), 'class' => 'custom-select'],
            ],
            ...parent::extraFilters($request),
        ];
    }

    protected function applyFilters(Builder $collection, $request): void
    {
        parent::applyFilters($collection, $request);

        $committeeId = $this->filterValue($request, 'committee_id');
        if ($committeeId !== null) {
            $collection->where('committee_id', $committeeId);
        }
    }

    public function filter($request): Builder
    {
        return parent::filter($request)->whereHas('committee')->with('committee');
    }

    public function sortListFor(int $committeeId): Collection
    {
        return $this->model->newQuery()->where('committee_id', $committeeId)->ordered()->get();
    }

    /**
     * Delete one model at a time so its photo files go with it.
     */
    public function deleteRecord($request, $imageRemoveParams = '')
    {
        $this->model->newQuery()->find($request->id)?->delete();
    }

    /**
     * "Select all" deletes what the grid is showing (its committee filter included), never
     * every committee's members.
     */
    public function destroyMultiple($request, $removeFile = false, $notDeleteIds = [])
    {
        if ($request->get('selectAll')) {
            $excluded = array_map('intval', array_filter(explode(',', (string) $request->get('idsNotToDelete'))));
            $members = $this->filter($request)->whereNotIn('committee_member.id', $excluded)->get();
        } else {
            $ids = array_filter(explode(',', (string) $request->get('idsToDelete')));
            $members = $this->model->newQuery()->whereKey($ids)->get();
        }

        $members->each->delete();
    }
}
