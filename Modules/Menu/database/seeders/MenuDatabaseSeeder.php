<?php

namespace Modules\Menu\Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Entry point for `module:seed Menu`. It runs only the idempotent seeders.
 * `MenuTableSeeder` (the fresh-install sidebar) inserts fixed ids, so it is not called here.
 */
class MenuDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MemberMenuLabelSeeder::class);
    }
}
