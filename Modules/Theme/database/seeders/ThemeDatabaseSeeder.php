<?php

namespace Modules\Theme\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Theme\Models\Theme;

class ThemeDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // The Theme screen reads and writes row 1.
        if (Theme::query()->exists()) {
            return;
        }

        try {
            $theme = new Theme;
            $theme->id = 1;
            $theme->setting = '{".main-header":"navbar-light navbar-white",".nav-sidebar":"nav-child-indent"}';
            $theme->save();
        } catch (\Throwable $e) {
            echo 'error', $e->getMessage();
        }
    }
}
