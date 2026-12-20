<?php

namespace Modules\Website\Repositories\Cache;

use Illuminate\Support\Collection;
use Modules\Website\Repositories\BulletinRepository;

class CacheBulletinDecorator extends AbstractCacheWebsiteDecorator implements BulletinRepository
{
    public function __construct(BulletinRepository $repository)
    {
        parent::__construct($repository, 'bulletin');
    }

    public function forHome(int $limit): Collection
    {
        return $this->remember(fn () => $this->repository->forHome($limit));
    }
}
