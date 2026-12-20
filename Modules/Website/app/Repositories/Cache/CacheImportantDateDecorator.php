<?php

namespace Modules\Website\Repositories\Cache;

use Illuminate\Support\Collection;
use Modules\Website\Repositories\ImportantDateRepository;

class CacheImportantDateDecorator extends AbstractCacheWebsiteDecorator implements ImportantDateRepository
{
    public function __construct(ImportantDateRepository $repository)
    {
        parent::__construct($repository, 'important_date');
    }

    public function forHome(): Collection
    {
        return $this->remember(fn () => $this->repository->forHome());
    }
}
