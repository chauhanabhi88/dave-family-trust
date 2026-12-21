<?php

namespace Modules\Settings\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Settings;

/**
 * The settings of the screens that came with the CMS. Only keys that are missing are added, so
 * saved values are never overwritten and it does not matter which module seeded first.
 * The `customer` group is CustomerSettingsSeeder's.
 */
class SettingsTableSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->defaults() as $name => $defaults) {
            $row = Settings::firstOrNew(['name' => $name]);
            $current = $row->exists ? (json_decode((string) $row->value, true) ?: []) : [];
            $row->value = json_encode($current + $defaults);
            $row->save();
        }
    }

    /**
     * @return array<string, array<string, string|null>>
     */
    protected function defaults(): array
    {
        $images = ['max_upload_size' => '1', 'image_type' => 'jpeg,jpg,png'];
        $email = (string) config('mail.from.address');

        return [
            'attribute' => $images,
            'banner' => $images,
            'blog' => $images + ['min_upload_size' => null],
            'core' => [
                'per_page' => '20',
                'default_per_page' => '20',
                'timezone' => 'Asia/Kolkata',
                'per_page_front_pagination' => '2',
                'import_translation_type' => null,
                'escape_html_ignore_column' => 'body,content,terms_conditions,terms_and_conditions',
                'max_delete_limit' => '1000',
                'maintenance_mode_message' => null,
                'view_password' => '1',
                'show_google_map' => null,
                'google_map_key' => null,
            ],
            'cron' => ['cron_schedule_delete_time' => '1440'],
            'directory' => ['import_country_type' => 'xlsx'],
            'mail' => ['sender_name' => 'Parivar Trust', 'sender_email' => $email, 'recipient_admin_email' => $email],
        ];
    }
}
