<?php

beforeEach(function () {
    setModuleSettings('website', ['site_name' => 'Patel Parivar Trust', 'default_meta_description' => 'Community site.']);
});

it('serves the manifest from the site settings', function () {
    $response = $this->get('/manifest.json')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/manifest+json')
        ->and($response->headers->get('Cache-Control'))->toContain('max-age=3600')
        ->and($response->headers->getCookies())->toBeEmpty();

    $response->assertJsonPath('id', '/')
        ->assertJsonPath('name', 'Patel Parivar Trust')
        ->assertJsonPath('short_name', 'Parivar Trust')
        ->assertJsonPath('description', 'Community site.')
        ->assertJsonPath('start_url', '/?source=pwa')
        ->assertJsonPath('scope', '/')
        ->assertJsonPath('display', 'standalone')
        ->assertJsonPath('theme_color', '#0F2A44')
        ->assertJsonPath('background_color', '#FFFFFF')
        ->assertJsonPath('icons.2.purpose', 'maskable');
});

it('prefers the PWA settings and ignores a colour that is not a colour code', function () {
    setModuleSettings('laravelpwa', ['app_name' => 'Parivar App', 'short_name' => 'Parivar', 'theme_color' => '#123456', 'background_color' => 'white; }']);

    $this->get('/manifest.json')
        ->assertJsonPath('name', 'Parivar App')
        ->assertJsonPath('short_name', 'Parivar')
        ->assertJsonPath('theme_color', '#123456')
        ->assertJsonPath('background_color', '#FFFFFF');
});

it('lists shortcuts to pages that exist', function () {
    $shortcuts = $this->get('/manifest.json')->json('shortcuts');

    expect(array_column($shortcuts, 'url'))->toBe(['/members', '/donation', '/gallery', '/contact-us']);
});

it('carries no leftover branding', function () {
    expect($this->get('/manifest.json')->getContent())->not->toContain('Laundry')->not->toContain('Shortcut Link');
});
