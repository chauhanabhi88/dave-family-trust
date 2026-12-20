<?php

use Modules\Settings\Models\Settings;
use Nwidart\Modules\Facades\Module;

/**
 * Saving a tab with the values it already holds must leave the row byte-for-byte identical.
 * Only the `db` inputs are posted: `env` fields would rewrite .env and run config:cache.
 */
it('leaves every existing tab unchanged when it is saved with its current values', function (string $moduleName) {
    $module = Module::find($moduleName);
    $elements = require $module->getPath().'/config/settings.php';

    $dbFields = collect($elements)->flatMap(fn ($fields) => $fields)
        ->filter(fn ($field) => ($field['storage'] ?? 'db') === 'db');

    $stored = [];
    $posted = [];
    foreach ($dbFields as $key => $field) {
        $stored[$key] = $field['type'] === 'number' ? '7' : "value of {$key}";
        $posted[$key] = $field['type'] === 'password' ? '************' : $stored[$key];
    }

    setModuleSettings($module->getLowerName(), $stored);
    $before = Settings::where('name', $module->getLowerName())->value('value');

    actingAsAdmin();
    $this->post(route('admin.settings.save'), ['db' => [$module->getLowerName() => $posted]])
        ->assertSessionHas('success');

    expect(Settings::where('name', $module->getLowerName())->value('value'))->toBe($before);
})->with(['core', 'customer', 'mail', 'cron', 'attribute', 'directory', 'language', 'banner']);

it('renders every existing tab', function (string $moduleName) {
    actingAsAdmin();

    $this->getJson(route('admin.settings.getModuleSetting', ['module' => $moduleName]))
        ->assertOk()
        ->assertJsonPath('type', 'success');
})->with(['core', 'customer', 'mail', 'cron', 'attribute', 'directory', 'language', 'banner']);

it('creates the row for a tab that was never saved', function () {
    actingAsAdmin();

    $this->post(route('admin.settings.save'), ['db' => ['core' => ['per_page' => '40']]])
        ->assertSessionHas('success');

    expect(json_decode(Settings::where('name', 'core')->value('value'), true))->toBe(['per_page' => '40']);
});

it('reads values with a default through the settings helper', function () {
    setModuleSettings('core', ['per_page' => '40', 'empty' => '']);

    expect(settings('core', 'per_page'))->toBe('40')
        ->and(settings('core', 'missing'))->toBeNull()
        ->and(settings('core', 'missing', 10240))->toBe(10240)
        ->and(settings('core', 'empty', 'fallback'))->toBe('')
        ->and(settings('nope', 'anything', 'fallback'))->toBe('fallback')
        ->and(settings('nope'))->toBeNull()
        ->and(settings('core'))->toBe(['per_page' => '40', 'empty' => '']);
});
