<?php

use Illuminate\Support\Facades\View;
use Modules\Settings\Repositories\SettingsRepository;

beforeEach(function () {
    $this->withoutVite();
    View::addNamespace('themetest', __DIR__.'/views');
});

function renderApp(string $body = '<p>Hello body</p>', array $data = []): string
{
    return view('themetest::page', ['body' => $body] + $data)->render();
}

it('renders the new layout with a skip link, main landmark and no livewire text', function () {
    $html = renderApp();

    expect($html)->toContain('<main id="content"')
        ->toContain('href="#content"')
        ->toContain('Skip to content')
        ->toContain('<html lang="en"')
        ->toContain('Hello body')
        ->not->toContain('@livewire')
        ->not->toContain('livewire');
});

it('puts the page title and meta from the child view into the head', function () {
    $html = renderApp();

    expect($html)->toContain('<title>Child page | ')
        ->toContain('<meta name="description" content="Child description">')
        ->toContain('property="og:title" content="Child page"');
});

it('renders the header, main menu and footer without any data from the Website module', function () {
    $html = renderApp();

    expect($html)->toContain('aria-label="Main"')
        ->toContain('>Donation<')
        ->toContain('Log In')
        ->toContain('<footer')
        ->toContain('aria-labelledby="f-guide"');
});

it('shows Donation once per menu, as the button, when the menu supplies it too', function () {
    $html = renderApp('x', ['site' => [
        'menu' => [
            ['label' => 'Home', 'url' => '/', 'routes' => ['homepage']],
            ['label' => 'Donation', 'url' => '/donation', 'routes' => ['donation.*'], 'cta' => true],
        ],
    ]]);

    preg_match_all('/<nav aria-label="Main(?: \(mobile\))?".*?<\/nav>/s', $html, $menus);

    expect($menus[0])->toHaveCount(2);

    foreach ($menus[0] as $menu) {
        expect(substr_count($menu, '>Donation</a>'))->toBe(1)
            ->and($menu)->toContain('bg-accent');
    }
});

it('shows the member name and a POST logout form when a member is logged in', function () {
    actingAsMember();

    $html = renderApp();

    expect($html)->toContain('Log Out')->toContain('method="POST"')->not->toContain('>Log In<');
});

it('uses what the Website composer supplies over the defaults', function () {
    $html = renderApp('x', ['site' => [
        'name' => 'Parivar Trust',
        'email' => 'info@example.org',
        'phones' => [['label' => '+91 98765 43210', 'tel' => '+919876543210']],
        'menu' => [
            ['label' => 'Home', 'url' => '/', 'routes' => ['homepage']],
            ['label' => 'Management', 'url' => '#', 'routes' => [], 'children' => [
                ['label' => 'Past Chairmen', 'url' => '/p'],
                ['heading' => 'Committee'],
                ['label' => 'Website Committee', 'url' => '/c', 'nested' => true],
            ]],
        ],
        'visitors' => 7,
        'visitors_url' => '/visitors-online',
        'social' => ['Facebook' => 'https://facebook.com/x'],
        'address' => "Line 1\nLine 2",
    ]]);

    expect($html)->toContain('Parivar Trust')
        ->toContain('mailto:info@example.org')
        ->toContain('tel:+919876543210')
        ->toContain('Past Chairmen')
        ->toContain('Committee')
        ->toContain('Website Committee')
        ->toContain('<span x-text="count">7</span>')
        ->toContain('>visitors</span> online')
        ->toContain('rel="noopener"')
        ->toContain('Line 1<br />');
});

it('prints the pwa-clear meta only when the logout flash is set', function () {
    expect(renderApp())->not->toContain('name="pwa-clear"');

    session()->flash('pwa_clear', 1);

    expect(renderApp())->toContain('<meta name="pwa-clear" content="1">');
});

it('does not touch the old master layout views', function () {
    expect(view()->exists('theme::layouts.frontend.master'))->toBeTrue()
        ->and(view()->exists('theme::layouts.frontend.partials.header'))->toBeTrue()
        ->and(view()->exists('theme::layouts.frontend.partials.footer'))->toBeTrue();
});

it('renders even if the settings repository fails', function () {
    app()->bind(SettingsRepository::class, fn () => throw new RuntimeException('settings unavailable'));

    expect(renderApp())->toContain('<main id="content"');
});

it('shows the logo from the website settings when it exists on disk', function () {
    setModuleSettings('website', ['logo' => 'test-logo.png', 'site_name' => 'Parivar Trust']);
    $dir = public_path('storage/website');
    @mkdir($dir, 0777, true);
    file_put_contents($dir.'/test-logo.png', 'x');

    try {
        expect(renderApp())->toContain('/storage/website/test-logo.png');
    } finally {
        @unlink($dir.'/test-logo.png');
    }
});
