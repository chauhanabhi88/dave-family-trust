<?php

namespace Modules\Management\Repositories\Eloquent;

use Modules\Management\Repositories\PastChairmanRepository;

class EloquentPastChairmanRepository extends AbstractManagementRepository implements PastChairmanRepository
{
    protected function entityKey(): string
    {
        return 'past_chairman';
    }
}
