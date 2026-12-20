<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Modules\Settings\Events\SettingsSaved;
use Modules\Settings\Models\Settings;

beforeEach(function () {
    fakeSettingsModule('Demo', [
        'Demo group' => [
            'site_name' => ['label' => 'Site name', 'type' => 'text', 'storage' => 'db'],
            'api_secret' => ['label' => 'Secret', 'type' => 'password', 'storage' => 'db'],
            'logo' => ['label' => 'Logo', 'type' => 'image', 'storage' => 'db'],
        ],
    ]);
});

it('dispatches once with the module, old and new values and the admin id', function () {
    Event::fake([SettingsSaved::class]);
    $admin = actingAsAdmin();
    setModuleSettings('demo', ['site_name' => 'Before']);

    $this->post(route('admin.settings.save'), ['db' => ['demo' => ['site_name' => 'After']]]);

    Event::assertDispatchedTimes(SettingsSaved::class, 1);
    Event::assertDispatched(SettingsSaved::class, fn (SettingsSaved $event) => $event->module === 'demo'
        && $event->old === ['site_name' => 'Before']
        && $event->new === ['site_name' => 'After']
        && $event->adminId === $admin->id);
});

it('masks password values in both arrays', function () {
    Event::fake([SettingsSaved::class]);
    actingAsAdmin();
    setModuleSettings('demo', ['api_secret' => 'old-secret']);

    $this->post(route('admin.settings.save'), ['db' => ['demo' => ['api_secret' => 'new-secret']]]);

    Event::assertDispatched(SettingsSaved::class, fn (SettingsSaved $event) => $event->old['api_secret'] === '***'
        && $event->new['api_secret'] === '***');
    expect(json_decode(Settings::where('name', 'demo')->value('value'), true)['api_secret'])->toBe('new-secret');
});

it('keeps the stored password when the masked placeholder is posted back', function () {
    actingAsAdmin();
    setModuleSettings('demo', ['api_secret' => 'old-secret']);

    $this->post(route('admin.settings.save'), ['db' => ['demo' => ['api_secret' => '************']]]);

    expect(json_decode(Settings::where('name', 'demo')->value('value'), true)['api_secret'])->toBe('old-secret');
});

it('dispatches nothing when validation fails', function () {
    Event::fake([SettingsSaved::class]);
    actingAsAdmin();

    $this->post(route('admin.settings.save'), [
        'db' => ['demo' => ['site_name' => 'After']],
        'db_file' => ['demo' => ['logo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]],
    ])->assertSessionHas('error');

    Event::assertNotDispatched(SettingsSaved::class);
});

it('is dispatched by the real controller for a real module tab', function () {
    Event::fake([SettingsSaved::class]);
    actingAsAdmin();

    $this->post(route('admin.settings.save'), ['db' => ['core' => ['per_page' => '30']]]);

    Event::assertDispatched(SettingsSaved::class, fn (SettingsSaved $event) => $event->module === 'core');
});
