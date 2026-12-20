<?php

use Modules\Core\Database\Seeders\CaptchaSettingsSeeder;
use Modules\Settings\Models\Settings;

it('seeds the captcha defaults without overwriting existing core settings', function () {
    setModuleSettings('core', ['per_page' => '50', 'captcha_type' => 'code']);

    (new CaptchaSettingsSeeder)->run();
    (new CaptchaSettingsSeeder)->run();

    $values = json_decode(Settings::where('name', 'core')->value('value'), true);

    expect($values['per_page'])->toBe('50')
        ->and($values['captcha_type'])->toBe('code')
        ->and($values['captcha_length'])->toBe(5)
        ->and($values['captcha_ttl_minutes'])->toBe(10)
        ->and($values['captcha_enabled'])->toBe(config('core.disabled'))
        ->and(Settings::where('name', 'core')->count())->toBe(1);
});

it('creates the core settings row when none exists', function () {
    (new CaptchaSettingsSeeder)->run();

    expect(json_decode(Settings::where('name', 'core')->value('value'), true))
        ->toHaveKeys(['captcha_enabled', 'captcha_type', 'captcha_length', 'captcha_ttl_minutes']);
});

it('shows the captcha group on the Core settings tab', function () {
    actingAsAdmin();

    $html = $this->getJson(route('admin.settings.getModuleSetting', ['module' => 'Core']))
        ->assertOk()
        ->assertJsonPath('type', 'success')
        ->json('content.html');

    expect($html)->toContain(trans('core::core.settings.captcha'))
        ->toContain('db[core][captcha_enabled]')
        ->toContain('db[core][captcha_type]')
        ->toContain('db[core][captcha_length]')
        ->toContain('db[core][captcha_ttl_minutes]')
        ->toContain('db[core][per_page]');
});
