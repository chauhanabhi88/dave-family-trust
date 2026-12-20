<?php

namespace Modules\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Settings;

class CaptchaSettingsSeeder extends Seeder
{
    /**
     * Add the captcha defaults to the `core` settings row without overwriting keys that are already set.
     */
    public function run(): void
    {
        $defaults = [
            'captcha_enabled' => app()->isProduction() ? config('core.enabled') : config('core.disabled'),
            'captcha_type' => 'math',
            'captcha_length' => 5,
            'captcha_ttl_minutes' => 10,
        ];

        $row = Settings::firstOrNew(['name' => 'core']);
        $current = $row->exists ? (json_decode((string) $row->value, true) ?: []) : [];

        $row->value = json_encode(array_merge($defaults, $current));
        $row->save();
    }
}
