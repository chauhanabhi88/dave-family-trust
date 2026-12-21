<?php

namespace Modules\LaravelPWA\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fills the `laravelpwa` settings row with the defaults declared in config/settings.php. Only
 * keys that are missing are added, so values the Trust has already saved are never overwritten.
 */
class LaravelPWASettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [];
        foreach (require __DIR__.'/../../config/settings.php' as $items) {
            foreach ($items as $key => $item) {
                if (array_key_exists('default', $item)) {
                    $defaults[$key] = (string) $item['default'];
                }
            }
        }

        $row = DB::table('settings')->where('name', 'laravelpwa')->first();
        $current = $row ? (json_decode($row->value, true) ?: []) : [];
        $value = json_encode($current + $defaults, JSON_UNESCAPED_UNICODE);

        if ($row) {
            DB::table('settings')->where('id', $row->id)->update(['value' => $value, 'updated_at' => now()]);

            return;
        }

        DB::table('settings')->insert(['name' => 'laravelpwa', 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
    }
}
