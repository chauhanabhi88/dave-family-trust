<?php

namespace Modules\Banner\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Banner\Models\BannerGroup;

/**
 * The banner group the home page slider reads (`home-slider`). Safe to run again.
 */
class HomeSliderGroupSeeder extends Seeder
{
    public function run(): void
    {
        $group = BannerGroup::updateOrCreate(['code' => 'home-slider'], ['status' => config('core.enabled'), 'sort_order' => 1]);

        $exists = DB::table('banner_group_translation')->where(['banner_group_id' => $group->id, 'locale' => 'en'])->exists();

        if (! $exists) {
            DB::table('banner_group_translation')->insert([
                'banner_group_id' => $group->id, 'locale' => 'en', 'name' => 'Home Slider', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
