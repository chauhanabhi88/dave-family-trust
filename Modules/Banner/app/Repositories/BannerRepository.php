<?php

namespace Modules\Banner\Repositories;

use Modules\Core\Repositories\BaseRepository;

interface BannerRepository extends BaseRepository
{
    /**
     * Save the position of each banner id, starting at 1.
     *
     * @param  array<int, int|string>  $orderedIds
     * @param  array<string, mixed>  $scope
     */
    public function reorder(array $orderedIds, array $scope = []): void;
}
