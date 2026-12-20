<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

beforeEach(fn () => $this->withoutVite());

it('renders the seo component with title pattern, open graph and an absolute image', function () {
    config(['app.name' => 'Parivar Trust']);

    $html = Blade::render('<x-theme::frontend.seo title="X" image="/img/share.jpg" description="Desc" />');

    expect($html)->toContain('<title>X | Parivar Trust</title>')
        ->toContain('property="og:title" content="X"')
        ->toContain('property="og:image" content="'.url('/img/share.jpg').'"')
        ->toContain('name="twitter:card" content="summary_large_image"')
        ->toContain('name="theme-color" content="#0F2A44"')
        ->toContain('<link rel="canonical"');
});

it('can mark a page noindex', function () {
    expect(Blade::render('<x-theme::frontend.seo title="X" :noindex="true" />'))->toContain('content="noindex, nofollow"');
});

it('renders breadcrumbs with json-ld and marks the last crumb current', function () {
    $html = Blade::render('<x-theme::frontend.page-header title="Members" :breadcrumbs="[[\'Home\', \'/\'], [\'Members\', \'/members\'], [\'Asha\']]" />');

    preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $match);
    $data = json_decode($match[1], true);

    expect($data['itemListElement'])->toHaveCount(3)
        ->and($data['itemListElement'][2]['name'])->toBe('Asha')
        ->and($html)->toContain('aria-label="Breadcrumb"')
        ->and(substr_count($html, 'aria-current="page"'))->toBe(1)
        ->and($html)->toContain('<h1');
});

it('renders a flash message with the right role', function () {
    session(['success' => 'Saved']);
    $ok = Blade::render('<x-theme::frontend.flash />');

    session()->forget('success');
    session(['error' => 'Failed']);
    $bad = Blade::render('<x-theme::frontend.flash />');

    expect($ok)->toContain('role="status"')->toContain('Saved')
        ->and($bad)->toContain('role="alert"')->toContain('Failed');
});

it('renders nothing for the flash component when there is no message', function () {
    expect(trim(Blade::render('<x-theme::frontend.flash />')))->toBe('');
});

it('renders the copy field with the value and an accessible button name', function () {
    $html = Blade::render('<x-theme::frontend.copy-field label="UPI ID" value="trust@upi" />');

    expect($html)->toContain('trust@upi')->toContain('copyText(')->toContain('Copy<span class="sr-only"> UPI ID</span>')->toContain('aria-live="polite"');
});

it('renders the story strip as a labelled section with a list', function () {
    $html = Blade::render('<x-theme::frontend.story-strip heading="Student Corner" label="Student achievements"><x-theme::frontend.story-card title="Anaya" /></x-theme::frontend.story-strip>');

    expect($html)->toContain('<section aria-labelledby="strip-student-corner"')
        ->toContain('id="strip-student-corner"')
        ->toContain('<ul role="list"')
        ->toContain('aria-label="Student achievements"')
        ->toContain('x-data="storyStrip"');
});

it('renders a story card with image dimensions, lazy loading, alt and external link rel', function () {
    $html = Blade::render('<x-theme::frontend.story-strip heading="Ads" label="Ads"><x-theme::frontend.story-card image="/a.jpg" thumb="/a-500.jpg" alt="Shop front" title="Sponsor" href="https://example.org" :external="true" fit="contain" /></x-theme::frontend.story-strip>');

    expect($html)->toContain('width="500" height="600"')
        ->toContain('loading="lazy"')
        ->toContain('alt="Shop front"')
        ->toContain('srcset="/a-500.jpg 500w, /a.jpg 1000w"')
        ->toContain('rel="noopener sponsored"')
        ->toContain('target="_blank"')
        ->toContain('object-contain');
});

it('falls back to the avatar svg in a story card with no image', function () {
    $html = Blade::render('<x-theme::frontend.story-strip heading="Donors" label="Donors"><x-theme::frontend.story-card title="Asha Patel" /></x-theme::frontend.story-strip>');

    expect($html)->toContain('<svg role="img"')->toContain('>AP<')->not->toContain('<img');
});

it('renders the qr card with a fixed size, descriptive alt and eager loading', function () {
    $html = Blade::render('<x-theme::frontend.qr-card image="/qr.png" payee="Parivar Trust" upi-id="trust@upi" />');

    expect($html)->toContain('alt="UPI QR code for Parivar Trust"')->toContain('width="260" height="260"')->toContain('loading="eager"')->toContain('trust@upi');
});

it('wires form fields to errors and aria', function () {
    view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag(['email' => ['Bad email']])));

    $html = Blade::render('<x-theme::frontend.form.input name="email" label="Email" type="email" required value="a@example.org" help="Used to log in." />');

    expect($html)->toContain('value="a@example.org"')
        ->toContain('aria-invalid="true"')
        ->toContain('aria-describedby="email-help email-error"')
        ->toContain('role="alert"')
        ->toContain('Bad email')
        ->toContain('for="email"')
        ->toContain('border-danger');
});

it('renders the pagination component only when there are pages', function () {
    $paginator = new LengthAwarePaginator(range(1, 10), 100, 10, 3, ['path' => '/members']);
    $single = new LengthAwarePaginator([1], 1, 10, 1, ['path' => '/members']);

    $html = Blade::render('<x-theme::frontend.pagination :paginator="$p" />', ['p' => $paginator]);

    expect($html)->toContain('aria-label="Pagination"')->toContain('aria-current="page"')->toContain('rel="next"')->toContain('rel="prev"')
        ->and(trim(Blade::render('<x-theme::frontend.pagination :paginator="$p" />', ['p' => $single])))->toBe('');
});

it('renders the captcha component only when the captcha is enabled', function () {
    setModuleSettings('core', ['captcha_enabled' => config('core.disabled')]);
    expect(trim(Blade::render('<x-theme::frontend.captcha form="contact" />')))->toBe('');

    setModuleSettings('core', ['captcha_enabled' => config('core.enabled')]);
    expect(Blade::render('<x-theme::frontend.captcha form="contact" />'))->toContain('name="captcha"')->toContain('/captcha/contact.png');
});

it('renders the honeypot with the field the Core rule checks', function () {
    expect(Blade::render('<x-theme::frontend.honeypot />'))->toContain('name="website_url"')->toContain('name="form_ts"');
});

it('renders every component without error on the style guide', function () {
    $html = view('theme::frontend.styleguide')->render();

    expect($html)->toContain('Style guide')->toContain('Student Corner')->toContain('role="tablist"');
});
