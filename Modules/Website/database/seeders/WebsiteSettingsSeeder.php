<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fills the `website` settings row with the defaults declared in config/settings.php. Only keys
 * that are missing are added, so values the Trust has already saved are never overwritten.
 */
class WebsiteSettingsSeeder extends Seeder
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

        $row = DB::table('settings')->where('name', 'website')->first();
        $current = $row ? (json_decode($row->value, true) ?: []) : [];
        $merged = $current + $defaults;

        if ($row) {
            DB::table('settings')->where('id', $row->id)->update(['value' => json_encode($merged, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);

            return;
        }

        DB::table('settings')->insert(['name' => 'website', 'value' => json_encode($merged, JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);
    }
}
