<?php

namespace Modules\LaravelPWA\Database\Seeders;

use Illuminate\Database\Seeder;

class LaravelPWADatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(LaravelPWASettingsSeeder::class);
    }
}
