<?php

use Illuminate\Support\Facades\Storage;
use Modules\Theme\Support\SiteLayoutData;

beforeEach(fn () => Storage::fake('public'));

function uploadLogo(string $svgAttributes): void
{
    Storage::disk('public')->put('settings/website/logo.svg', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" '.$svgAttributes.'></svg>');
    setModuleSettings('website', ['logo' => 'settings/website/logo.svg', 'site_name' => 'Samaj Name', 'tagline' => 'Samaj Tagline']);
}

it('shows a wide logo on its own, at its own shape', function () {
    uploadLogo('width="372.96" height="78.96" viewBox="0 0 372.96 78.96"');

    $html = $this->get('/contact-us')->assertOk()->getContent();
    $header = substr($html, 0, strpos($html, '</header>'));

    expect(SiteLayoutData::logoIsWide())->toBeTrue()
        ->and($header)->toContain('data-logo="wide"')
        ->toContain('alt="Samaj Name"')
        ->not->toContain('Samaj Tagline');
});

it('keeps the name and tagline beside a square mark', function () {
    uploadLogo('width="96" height="96"');

    $html = $this->get('/contact-us')->assertOk()->getContent();
    $header = substr($html, 0, strpos($html, '</header>'));

    expect(SiteLayoutData::logoIsWide())->toBeFalse()
        ->and($header)->not->toContain('data-logo="wide"')
        ->toContain('Samaj Name')
        ->toContain('Samaj Tagline');
});

it('treats a missing or unreadable logo as not wide', function () {
    setModuleSettings('website', ['logo' => 'settings/website/gone.svg']);
    expect(SiteLayoutData::logoIsWide())->toBeFalse();

    Storage::disk('public')->put('settings/website/gone.svg', 'not an image');
    expect(SiteLayoutData::logoIsWide())->toBeFalse();
});
