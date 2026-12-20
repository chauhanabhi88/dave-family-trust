<?php

namespace Modules\Website\Observers;

use Modules\Website\Services\SiteMenu;

/**
 * Forgets the cached public menu whenever a model that feeds it changes (a knowledge page,
 * a committee). Attached to the models by WebsiteServiceProvider.
 */
class FlushSiteMenu
{
    public function saved($model): void
    {
        SiteMenu::flush();
    }

    public function deleted($model): void
    {
        SiteMenu::flush();
    }

    public function restored($model): void
    {
        SiteMenu::flush();
    }
}
