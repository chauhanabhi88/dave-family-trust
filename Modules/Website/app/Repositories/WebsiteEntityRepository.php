<?php

namespace Modules\Website\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Modules\Core\Repositories\BaseRepository;

/**
 * What every Website admin entity repository offers on top of the base CRUD surface.
 */
interface WebsiteEntityRepository extends BaseRepository
{
    /**
     * @return list<array<string, mixed>>
     */
    public function getFilters($request);

    public function pagination($request);

    public function filter($request): Builder;

    /**
     * Every row in display order, for the drag-and-drop sort page.
     *
     * @return Collection<int, Model>
     */
    public function sortList(): Collection;

    /**
     * @param  array<int, int|string>  $orderedIds
     */
    public function reorder(array $orderedIds, array $scope = []): void;
}
