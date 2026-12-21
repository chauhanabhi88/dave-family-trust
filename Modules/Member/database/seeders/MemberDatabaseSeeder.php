<?php

namespace Modules\Member\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Directory\Database\Seeders\IndiaDirectorySeeder;
use Modules\Website\Services\SiteMenu;

class MemberDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            IndiaDirectorySeeder::class,
            MemberSettingsSeeder::class,
            BackfillMemberProfilesSeeder::class,
            MemberMenuSeeder::class,
            MemberColumnSeeder::class,
            MemberCronSeeder::class,
        ]);

        // The public menu is cached; the directory link was a placeholder before this module.
        SiteMenu::flush();
    }
}
