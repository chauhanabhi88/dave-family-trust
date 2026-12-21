<?php

namespace Modules\Member\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Customer\Database\Seeders\CustomerSettingsSeeder;
use Modules\Settings\Models\Settings;

/**
 * Merge the directory defaults into the `member` settings row, keeping any value already set.
 */
class MemberSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CustomerSettingsSeeder::class);

        $row = Settings::firstOrNew(['name' => 'member']);
        $current = $row->exists ? (json_decode((string) $row->value, true) ?: []) : [];

        $row->value = json_encode(array_merge(
            config('member.defaults'),
            array_filter($current, fn ($value) => $value !== null && $value !== '')
        ));
        $row->save();
    }
}
