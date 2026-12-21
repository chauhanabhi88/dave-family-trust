<?php

namespace Modules\Gallery\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Website\Services\SiteMenu;

class GalleryDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([GalleryMenuSeeder::class, GalleryColumnSeeder::class]);

        // The public menu is cached; the gallery link was a placeholder before this module.
        SiteMenu::flush();
    }
}
