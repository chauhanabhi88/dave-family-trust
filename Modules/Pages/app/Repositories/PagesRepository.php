<?php

namespace Modules\Pages\Repositories;

use Modules\Core\Repositories\BaseRepository;

interface PagesRepository extends BaseRepository
{
    /**
     * Save the position of each page id, starting at 1.
     *
     * @param  array<int, int|string>  $orderedIds
     * @param  array<string, mixed>  $scope
     */
    public function reorder(array $orderedIds, array $scope = []): void;
}
