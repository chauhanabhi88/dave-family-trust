<?php

use Modules\LaravelPWA\Database\Seeders\LaravelPWASettingsSeeder;

it('shows the PWA tab of the settings screen', function () {
    actingAsAdmin();

    $response = $this->get(route('admin.settings.getModuleSetting', updateUrlParams()).'?module=laravelpwa')
        ->assertOk();

    expect($response->json('message'))->toBeNull();

    $html = $response->json('content.html');

    expect($html)->toContain('Enable the installable app')
        ->toContain('db[laravelpwa][short_name]')
        ->toContain('db_file[laravelpwa][app_icon]')
        ->toContain('Changes reach installed apps');
});

it('seeds the defaults switched off and keeps saved values', function () {
    setModuleSettings('laravelpwa', ['short_name' => 'Parivar']);

    (new LaravelPWASettingsSeeder)->run();

    expect((int) settings('laravelpwa', 'pwa_enabled'))->toBe((int) config('core.no'))
        ->and(settings('laravelpwa', 'short_name'))->toBe('Parivar')
        ->and(settings('laravelpwa', 'theme_color'))->toBe('#0F2A44');
});
