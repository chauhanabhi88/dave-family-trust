<?php

namespace Modules\Management\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Website\Services\SiteMenu;

class ManagementDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CommitteeSeeder::class,
            ManagementMenuSeeder::class,
            ManagementColumnSeeder::class,
        ]);

        // The public menu is cached; before the module existed its links were placeholders.
        SiteMenu::flush();
    }
}
