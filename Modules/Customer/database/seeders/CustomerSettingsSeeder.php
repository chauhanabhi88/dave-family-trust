<?php

namespace Modules\Customer\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Settings;

class CustomerSettingsSeeder extends Seeder
{
    /**
     * Merge the member defaults into the `customer` settings row, keeping any value already set.
     */
    public function run(): void
    {
        $defaults = [
            'email_verification' => 1,
            'min_password_length' => 8,
            'max_password_length' => 64,
            'max_upload_size' => 2048,
            'image_type' => 'jpg,jpeg,png,webp',
        ];

        $row = Settings::firstOrNew(['name' => 'customer']);
        $current = $row->exists ? (json_decode((string) $row->value, true) ?: []) : [];

        $row->value = json_encode(array_merge($defaults, array_filter($current, fn ($value) => $value !== null && $value !== '')));
        $row->save();
    }
}
