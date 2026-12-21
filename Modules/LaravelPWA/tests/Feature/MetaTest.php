<?php

use Illuminate\Support\Facades\View;

beforeEach(function () {
    $this->withoutVite();
    View::addNamespace('themetest', base_path('Modules/Theme/tests/Feature/views'));
});

function publicPage(): string
{
    return view('themetest::page', ['body' => 'x'])->render();
}

it('adds nothing to the page while the app is switched off', function () {
    expect(publicPage())->not->toContain('rel="manifest"')->not->toContain('apple-mobile-web-app');
});

it('adds the app tags when switched on', function () {
    setModuleSettings('laravelpwa', ['pwa_enabled' => config('core.yes'), 'theme_color' => '#123456']);

    $page = publicPage();

    expect($page)->toContain('<link rel="manifest" href="/manifest.json">')
        ->toContain('apple-mobile-web-app-capable')
        ->toContain('/pwa/icon-180.png')
        ->not->toContain('apple-touch-startup-image')
        ->not->toContain('msapplication')
        ->not->toContain('pwa-install-prompt')
        // The browser reads the first theme-color tag, so the app's must come first.
        ->and(strpos($page, 'content="#123456"'))->toBeLessThan(strpos($page, 'content="#0F2A44"'));
});

it('tells the page not to offer the install button when that is turned off', function () {
    setModuleSettings('laravelpwa', ['pwa_enabled' => config('core.yes'), 'show_install_prompt' => config('core.no')]);

    expect(publicPage())->toContain('<meta name="pwa-install-prompt" content="off">');
});

it('never adds the tags to the admin panel', function () {
    setModuleSettings('laravelpwa', ['pwa_enabled' => config('core.yes')]);

    $this->get(route('backend_login', updateUrlParams()))->assertOk()->assertDontSee('rel="manifest"', false);
});
