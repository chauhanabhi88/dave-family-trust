<?php

use Illuminate\Support\Facades\Validator;
use Modules\Core\Rules\Captcha;
use Modules\Core\Services\SimpleCaptcha;

function captchaValidator(array $data): Illuminate\Validation\Validator
{
    return Validator::make($data, ['captcha' => Captcha::rules('contact')]);
}

it('passes with no input while the captcha is disabled', function () {
    expect(captchaValidator([])->passes())->toBeTrue();
});

describe('when enabled', function () {
    beforeEach(function () {
        setModuleSettings('core', ['captcha_enabled' => config('core.enabled')]);
    });

    it('accepts the right answer', function () {
        app(SimpleCaptcha::class)->issue('contact', '11');

        expect(captchaValidator(['captcha' => '11'])->passes())->toBeTrue();
    });

    it('rejects a wrong answer with the message', function () {
        app(SimpleCaptcha::class)->issue('contact', '11');
        $validator = captchaValidator(['captcha' => '12']);

        expect($validator->passes())->toBeFalse()
            ->and($validator->errors()->first('captcha'))->toBe(trans('core::core.messages.captcha_failed'));
    });

    it('rejects an empty or missing answer', function () {
        app(SimpleCaptcha::class)->issue('contact', '11');

        expect(captchaValidator(['captcha' => ''])->passes())->toBeFalse()
            ->and(captchaValidator([])->passes())->toBeFalse();
    });

    it('rejects a missing answer even when used without the required rule', function () {
        $validator = Validator::make([], ['captcha' => [new Captcha('contact')]]);

        expect($validator->passes())->toBeFalse();
    });

    it('fails closed when GD is unavailable', function () {
        app()->instance(SimpleCaptcha::class, new class extends SimpleCaptcha
        {
            public function isAvailable(): bool
            {
                return false;
            }
        });

        $validator = captchaValidator(['captcha' => '11']);

        expect($validator->passes())->toBeFalse()
            ->and($validator->errors()->first('captcha'))->toBe(trans('core::core.messages.captcha_unavailable'));
    });
});
