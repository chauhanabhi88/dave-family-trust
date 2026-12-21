<?php

use Modules\LaravelPWA\Services\ServiceWorkerBuilder;

function enablePwa(): void
{
    setModuleSettings('laravelpwa', ['pwa_enabled' => config('core.yes')]);
}

function neverCached(string $path): bool
{
    return collect((new ServiceWorkerBuilder)->never())->contains(fn (string $pattern) => preg_match('#'.$pattern.'#', $path) === 1);
}

it('serves the worker as uncacheable JavaScript without a session', function () {
    enablePwa();

    $response = $this->get('/serviceworker.js')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/javascript')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->getCookies())->toBeEmpty()
        ->and($response->getContent())->toContain("addEventListener('fetch'")->toContain('const OFFLINE = "/offline"')->toContain('CLEAR_PAGES');
});

it('tells the worker its version, the built assets and every bypass rule', function () {
    enablePwa();
    $builder = new ServiceWorkerBuilder;
    $assets = json_decode(file_get_contents(public_path('build/manifest.json')), true);

    $script = $this->get('/serviceworker.js')->getContent();

    expect($script)->toContain('const VERSION = "'.$builder->version().'"')
        ->toContain('/build/'.$assets['resources/css/frontend.css']['file'])
        ->toContain('/build/'.$assets['resources/js/frontend.js']['file'])
        ->toContain(json_encode($builder->never(), JSON_UNESCAPED_SLASHES))
        ->toContain('const DONATION = new RegExp("^/donation/?$")');
});

it('keeps private paths out of the cache', function (string $path) {
    expect(neverCached($path))->toBeTrue();
})->with([
    '/backend', '/backend/dashboard', '/api/v1/customer', '/oauth/token', '/my-account', '/my-account/profile',
    '/customer/login', '/customer/myaccount', '/members', '/members/some-slug', '/member/photo', '/donation/thank-you/1',
    '/donation/receipt/1', '/storage/settings/donation/qr.png', '/storage/member/photos/a.jpg', '/captcha/contact.png',
    '/visitors-online', '/serviceworker.js', '/manifest.json',
]);

it('leaves public pages alone', function (string $path) {
    expect(neverCached($path))->toBeFalse();
})->with(['/', '/gallery', '/knowledge/history', '/contact-us', '/donors', '/membership-rules', '/build/assets/app.css']);

it('never stores the donation page', function () {
    $pattern = '#'.(new ServiceWorkerBuilder)->donationPattern().'#';

    expect(preg_match($pattern, '/donation'))->toBe(1)
        ->and(preg_match($pattern, '/donors'))->toBe(0);
});

it('precaches the offline page assets and changes version when the settings change', function () {
    enablePwa();
    $builder = new ServiceWorkerBuilder;

    expect(implode(' ', $builder->precache()))->toContain('/pwa/icon-192.png');

    $before = $builder->version();
    setModuleSettings('laravelpwa', ['offline_message' => 'No connection.']);

    expect($builder->version())->not->toBe($before);
});

it('serves a worker that removes itself while the app is switched off', function () {
    $script = $this->get('/serviceworker.js')->assertOk()->getContent();

    expect($script)->toContain('unregister()')->not->toContain("addEventListener('fetch'");
});
