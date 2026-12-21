<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Banner\Database\Seeders\HomeSliderGroupSeeder;
use Modules\Block\Database\Seeders\HomeWelcomeBlockSeeder;

class WebsiteDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            WebsiteSettingsSeeder::class,
            ImportantDateSeeder::class,
            TravelDistanceSeeder::class,
            SampleContentSeeder::class,
            HomeSliderGroupSeeder::class,
            HomeWelcomeBlockSeeder::class,
            WebsiteMenuSeeder::class,
            WebsiteColumnSeeder::class,
            WebsiteCronSeeder::class,
            BackupCronSeeder::class,
        ]);
    }
}
