<?php

namespace Modules\Banner\Repositories;

use Illuminate\Support\Collection;
use Modules\Banner\Models\Banner;
use Modules\Core\Repositories\BaseRepository;

interface BannerGroupRepository extends BaseRepository
{
    /**
     * Enabled banners of the enabled group `$code`, in display order, with their `$locale`
     * translation loaded. Returns models (getBannersByGroup() returns arrays).
     *
     * @return Collection<int, Banner>
     */
    public function getSlidesForGroup(string $code, string $locale);
}
