<?php

namespace Modules\Management\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Modules\Management\Models\Committee;
use Modules\Management\Repositories\CommitteeRepository;
use Modules\Website\Services\SiteMenu;

/**
 * Saving and deleting one committee clears the public menu through the model observer the
 * Website module attaches. Reordering and bulk deletes skip model events, so they clear it here.
 */
class EloquentCommitteeRepository extends AbstractManagementRepository implements CommitteeRepository
{
    protected function entityKey(): string
    {
        return 'committee';
    }

    public function filter($request): Builder
    {
        return parent::filter($request)->withCount('members');
    }

    public function create($data, $ignoreFields = [])
    {
        return parent::create($data, [...(array) $ignoreFields, 'description']);
    }

    public function update($model, $data, $ignoreFields = [], $orderBy = false)
    {
        return parent::update($model, $data, [...(array) $ignoreFields, 'description'], $orderBy);
    }

    public function reorder(array $orderedIds, array $scope = []): void
    {
        parent::reorder($orderedIds, $scope);
        SiteMenu::flush();
    }

    public function destroyMultiple($request, $removeFile = false, $notDeleteIds = [])
    {
        parent::destroyMultiple($request, $removeFile, $notDeleteIds);
        SiteMenu::flush();
    }

    public function findEnabledBySlug(string $slug): ?Committee
    {
        return $this->model->newQuery()
            ->enabled()
            ->where('slug', $slug)
            ->with(['members' => fn ($query) => $query->enabled()])
            ->first();
    }

    public function options(): array
    {
        return $this->model->newQuery()->ordered()->pluck('name', 'id')->all();
    }
}
