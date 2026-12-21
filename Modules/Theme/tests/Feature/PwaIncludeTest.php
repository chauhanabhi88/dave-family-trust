<?php

use Illuminate\Support\Facades\View;
use Nwidart\Modules\Facades\Module;

beforeEach(function () {
    $this->withoutVite();
    View::addNamespace('themetest', __DIR__.'/views');
});

it('does not include the manifest while the LaravelPWA module is disabled', function () {
    Module::shouldReceive('isEnabled')->with('LaravelPWA')->andReturn(false);

    expect(view('themetest::page', ['body' => 'x'])->render())->not->toContain('rel="manifest"');
});

it('never includes the manifest on the backend login page', function () {
    $this->get(route('backend_login', updateUrlParams()))->assertOk()->assertDontSee('rel="manifest"', false);
});

it('includes the manifest only when the module is enabled and its meta partial exists', function () {
    View::replaceNamespace('laravelpwa', __DIR__.'/views/pwa');
    Module::shouldReceive('isEnabled')->with('LaravelPWA')->andReturn(true);

    expect(view('themetest::page', ['body' => 'x'])->render())->toContain('<link rel="manifest" href="/manifest.json">');
});
