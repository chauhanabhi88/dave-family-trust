<?php

namespace Modules\Donation\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Website\Services\SiteMenu;

class DonationDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DonationSettingsSeeder::class,
            DonationMenuSeeder::class,
            DonationColumnSeeder::class,
            DonationCronSeeder::class,
        ]);

        // The public menu is cached; the donation link was a placeholder before this module.
        SiteMenu::flush();
    }
}
