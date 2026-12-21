<?php

namespace Modules\Contact\Repositories;

use Modules\Core\Repositories\BaseRepository;

interface ContactRepository extends BaseRepository
{
    /**
     * Mark rows read or unread. Only rows of $type are touched when it is given.
     *
     * @param  array<int, int|string>  $ids
     */
    public function markRead(array $ids, bool $read, int $adminId, ?int $type = null): int;

    /**
     * Unread rows of a type. Never cached, so a dashboard badge is always current.
     */
    public function countUnread(int $type): int;

    /**
     * Delete the rows a grid's mass-delete selected, limited to rows matching $scope (for example a
     * type). Unlike destroyMultiple() it never reaches rows outside the scope, even with "select all".
     *
     * @param  array<string, mixed>  $scope
     */
    public function destroyScoped($request, array $scope): int;
}
