<?php

namespace Modules\Core\Repositories\Concerns;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Drag-and-drop ordering for a repository whose table has a `sort_order` column.
 *
 * Repositories that are wrapped by a cache decorator must flush their entity
 * cache after calling this (`flushCacheFor($this->entityName)`).
 */
trait Reorderable
{
    /**
     * Save the position of each id, starting at 1.
     *
     * @param  array<int, int|string>  $orderedIds  Ids in their new order.
     * @param  array<string, mixed>  $scope  Column filters every id must satisfy, e.g. ['album_id' => 3].
     *
     * @throws InvalidArgumentException when an id does not exist or falls outside the scope.
     */
    public function reorder(array $orderedIds, array $scope = []): void
    {
        $ids = array_map('intval', array_values($orderedIds));
        $uniqueIds = array_values(array_unique($ids));

        DB::transaction(function () use ($uniqueIds, $scope) {
            $found = $this->model->newQuery()->where($scope)->whereIn($this->model->getKeyName(), $uniqueIds)->count();

            if ($found !== count($uniqueIds)) {
                throw new InvalidArgumentException('One or more ids to reorder do not exist or are outside the scope.');
            }

            foreach ($uniqueIds as $position => $id) {
                $this->model->newQuery()->where($scope)->whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });
    }
}
