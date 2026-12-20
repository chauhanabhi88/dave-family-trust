<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Modules\Settings\Models\Settings;

beforeEach(function () {
    Storage::fake('public');

    fakeSettingsModule('Demo', [
        'Demo group' => [
            'site_name' => ['label' => 'Site name', 'type' => 'text', 'storage' => 'db'],
            'office_address' => ['label' => 'Office address', 'type' => 'textarea', 'rows' => 4, 'storage' => 'db'],
            'logo' => ['label' => 'Logo', 'type' => 'image', 'storage' => 'db', 'max_kb' => 100, 'mimes' => 'jpg,jpeg,png,webp,svg'],
            'qr' => ['label' => 'QR', 'type' => 'image', 'storage' => 'db', 'max_kb' => 100, 'mimes' => 'jpg,jpeg,png,webp,svg'],
        ],
    ]);

    actingAsAdmin();
});

function demoSettings(): array
{
    $row = Settings::where('name', 'demo')->first();

    return $row ? json_decode($row->value, true) : [];
}

function saveDemo(array $db = [], array $files = [], array $remove = []): TestResponse
{
    return test()->post(route('admin.settings.save'), array_filter([
        'db' => ['demo' => $db],
        'db_file' => $files ? ['demo' => $files] : null,
        'db_remove' => $remove ? ['demo' => $remove] : null,
    ]));
}

it('renders textarea and image fields in the module tab', function () {
    setModuleSettings('demo', ['logo' => 'settings/demo/logo-old.png', 'office_address' => "Line 1\nLine 2"]);

    $html = $this->getJson(route('admin.settings.getModuleSetting', ['module' => 'demo']))
        ->assertJsonPath('type', 'success')
        ->json('content.html');

    expect($html)->toContain('<textarea')
        ->toContain('name="db[demo][office_address]"')
        ->toContain('rows="4"')
        ->toContain('Line 1')
        ->toContain('type="file"')
        ->toContain('name="db_file[demo][logo]"')
        ->toContain('name="db_remove[demo][logo]"')
        ->toContain('settings/demo/logo-old.png')
        ->toContain(trans('settings::settings.labels.no_image'));
});

it('saves multi-line text and round-trips it', function () {
    saveDemo(['site_name' => 'Trust', 'office_address' => "Line 1\nLine 2\nLine 3"]);

    expect(demoSettings()['office_address'])->toBe("Line 1\nLine 2\nLine 3");

    $html = $this->getJson(route('admin.settings.getModuleSetting', ['module' => 'demo']))->json('content.html');
    expect($html)->toContain('Line 1')->toContain('Line 3');
});

it('stores an uploaded image and the path in the settings', function () {
    saveDemo(['site_name' => 'Trust'], ['logo' => UploadedFile::fake()->image('logo.png', 80, 80)]);

    $path = demoSettings()['logo'];

    expect($path)->toStartWith('settings/demo/logo-')->toEndWith('.png');
    Storage::disk('public')->assertExists($path);
});

it('stores an image exactly as uploaded without recompressing it', function () {
    $file = UploadedFile::fake()->image('qr.png', 120, 120);
    $hash = hash_file('sha256', $file->getRealPath());

    saveDemo([], ['qr' => $file]);

    expect(hash('sha256', Storage::disk('public')->get(demoSettings()['qr'])))->toBe($hash);
});

it('replaces an image and deletes the previous file', function () {
    saveDemo([], ['logo' => UploadedFile::fake()->image('a.png', 80, 80)]);
    $first = demoSettings()['logo'];

    saveDemo([], ['logo' => UploadedFile::fake()->image('b.jpg', 80, 80)]);
    $second = demoSettings()['logo'];

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
});

it('clears the value and deletes the file when Remove is ticked', function () {
    saveDemo([], ['logo' => UploadedFile::fake()->image('a.png', 80, 80)]);
    $path = demoSettings()['logo'];

    saveDemo(['site_name' => 'Trust'], [], ['logo' => '1']);

    expect(demoSettings()['logo'])->toBe('');
    Storage::disk('public')->assertMissing($path);
});

it('keeps the image when the form is saved without a file', function () {
    saveDemo([], ['logo' => UploadedFile::fake()->image('a.png', 80, 80)]);
    $path = demoSettings()['logo'];

    saveDemo(['site_name' => 'Renamed', 'office_address' => 'New address']);

    expect(demoSettings())->toMatchArray(['logo' => $path, 'site_name' => 'Renamed']);
    Storage::disk('public')->assertExists($path);
});

it('rejects a non-image upload and writes nothing', function () {
    setModuleSettings('demo', ['site_name' => 'Before']);

    $response = saveDemo(['site_name' => 'After'], ['logo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]);

    $response->assertSessionHas('error');
    expect(demoSettings())->toBe(['site_name' => 'Before'])
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('rejects an image over the size limit', function () {
    $response = saveDemo(['site_name' => 'After'], ['logo' => UploadedFile::fake()->image('big.png', 80, 80)->size(500)]);

    $response->assertSessionHas('error');
    expect(demoSettings())->toBe([]);
});

it('accepts a clean SVG for the logo only', function () {
    $svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>';

    saveDemo([], ['logo' => UploadedFile::fake()->createWithContent('logo.svg', $svg)]);
    expect(demoSettings()['logo'])->toEndWith('.svg');

    saveDemo([], ['qr' => UploadedFile::fake()->createWithContent('qr.svg', $svg)])->assertSessionHas('error');
    expect(demoSettings())->not->toHaveKey('qr');
});

it('rejects an SVG that contains a script', function () {
    $svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

    saveDemo([], ['logo' => UploadedFile::fake()->createWithContent('logo.svg', $svg)])->assertSessionHas('error');

    expect(demoSettings())->toBe([]);
});

it('never writes invalid JSON', function () {
    setModuleSettings('demo', ['site_name' => 'Before']);

    saveDemo(['site_name' => "bad \xB1 utf8"])->assertSessionHas('error');

    $stored = Settings::where('name', 'demo')->value('value');
    expect(json_decode($stored, true))->toBe(['site_name' => 'Before']);
});
