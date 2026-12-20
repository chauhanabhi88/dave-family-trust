<?php

use Illuminate\Support\Facades\Blade;

function renderCaptcha(string $form = 'contact'): string
{
    return Blade::render("@include('core::partials.captcha', ['form' => '{$form}'])");
}

it('renders nothing while the captcha is disabled', function () {
    expect(trim(renderCaptcha()))->toBe('');
});

describe('when enabled', function () {
    beforeEach(function () {
        setModuleSettings('core', ['captcha_enabled' => config('core.enabled')]);
    });

    it('renders the image, the refresh button and the answer input', function () {
        $html = renderCaptcha();

        expect($html)->toContain(route('core.captcha.image', ['form' => 'contact']))
            ->toContain('name="captcha"')
            ->toContain('inputmode="numeric"')
            ->toContain('<button type="button"')
            ->toContain('alt="'.trans('core::core.labels.captcha_alt_math').'"');
    });

    it('uses a text keyboard for the code type', function () {
        setModuleSettings('core', ['captcha_type' => 'code']);

        expect(renderCaptcha())->toContain('inputmode="text"');
    });

    it('loads no third-party script or domain', function () {
        $html = renderCaptcha();
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';

        expect($html)->not->toContain('<script')
            ->and($html)->not->toMatch('~https?://(?!'.preg_quote($host, '~').')~')
            ->and($html)->not->toContain('recaptcha')
            ->and($html)->not->toContain('turnstile')
            ->and($html)->not->toContain('hcaptcha');
    });
});
