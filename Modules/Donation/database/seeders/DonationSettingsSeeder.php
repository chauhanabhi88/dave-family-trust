<?php

namespace Modules\Donation\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Settings;

/**
 * Merge the donation defaults into the `donation` settings row, keeping any value already set.
 * The UPI and bank values are never seeded.
 */
class DonationSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $row = Settings::firstOrNew(['name' => 'donation']);
        $current = $row->exists ? (json_decode((string) $row->value, true) ?: []) : [];

        $row->value = json_encode(array_merge(
            config('donation.defaults'),
            array_filter($current, fn ($value) => $value !== null && $value !== '')
        ));
        $row->save();
    }
}
