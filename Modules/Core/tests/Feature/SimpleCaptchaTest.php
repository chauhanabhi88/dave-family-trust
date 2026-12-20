<?php

use Modules\Core\Services\SimpleCaptcha;

beforeEach(function () {
    $this->captcha = app(SimpleCaptcha::class);
});

/**
 * Work out the answer to a displayed sum, or return the code itself.
 */
function captchaAnswerFor(string $text): string
{
    if (str_contains($text, '+')) {
        [$a, $b] = array_map('intval', explode('+', explode('=', $text)[0]));

        return (string) ($a + $b);
    }

    if (str_contains($text, '-')) {
        [$a, $b] = array_map('intval', explode('-', explode('=', $text)[0]));

        return (string) ($a - $b);
    }

    return $text;
}

it('issues sums whose answers are between 0 and 18', function () {
    foreach (range(1, 1000) as $i) {
        $challenge = $this->captcha->issue('contact');
        $answer = (int) captchaAnswerFor($challenge['text']);

        expect($answer)->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(18);
    }
});

it('issues codes from the allowed alphabet at the configured length', function () {
    setModuleSettings('core', ['captcha_type' => 'code', 'captcha_length' => 6]);

    foreach (range(1, 200) as $i) {
        $challenge = $this->captcha->issue('contact');

        expect($challenge['text'])->toHaveLength(6)
            ->and($challenge['text'])->toMatch('/^['.SimpleCaptcha::CODE_ALPHABET.']+$/');
    }
});

it('keeps only a hash of the answer in the session', function () {
    $challenge = $this->captcha->issue('contact');
    $answer = captchaAnswerFor($challenge['text']);
    $stored = session('captcha_challenge.contact');

    expect($stored)->toHaveKeys(['hash', 'expires'])
        ->and(json_encode($stored))->not->toContain('"'.$answer.'"')
        ->and($stored['hash'])->toHaveLength(64);
});

it('accepts the right answer once and refuses a second use', function () {
    $challenge = $this->captcha->issue('contact');
    $answer = captchaAnswerFor($challenge['text']);

    expect($this->captcha->check('contact', $answer))->toBeTrue()
        ->and($this->captcha->check('contact', $answer))->toBeFalse();
});

it('accepts a code in lower case', function () {
    setModuleSettings('core', ['captcha_type' => 'code']);
    $challenge = $this->captcha->issue('contact');

    expect($this->captcha->check('contact', strtolower($challenge['text'])))->toBeTrue();
});

it('refuses a wrong answer and consumes the challenge', function () {
    $this->captcha->issue('contact', '11');

    expect($this->captcha->check('contact', '12'))->toBeFalse()
        ->and($this->captcha->check('contact', '11'))->toBeFalse();
});

it('refuses an answer after the challenge expires', function () {
    setModuleSettings('core', ['captcha_ttl_minutes' => 10]);
    $this->captcha->issue('contact', '11');

    $this->travel(11)->minutes();

    expect($this->captcha->check('contact', '11'))->toBeFalse();
});

it('accepts an answer just before it expires', function () {
    setModuleSettings('core', ['captcha_ttl_minutes' => 10]);
    $this->captcha->issue('contact', '11');

    $this->travel(9)->minutes();

    expect($this->captcha->check('contact', '11'))->toBeTrue();
});

it('does not let a challenge for one form validate another', function () {
    $this->captcha->issue('contact', '11');

    expect($this->captcha->check('register', '11'))->toBeFalse()
        ->and($this->captcha->check('contact', '11'))->toBeTrue();
});

it('is off by default outside production and follows the setting', function () {
    expect($this->captcha->isEnabled())->toBeFalse();

    setModuleSettings('core', ['captcha_enabled' => config('core.enabled')]);
    expect($this->captcha->isEnabled())->toBeTrue();

    setModuleSettings('core', ['captcha_enabled' => config('core.disabled')]);
    expect($this->captcha->isEnabled())->toBeFalse();
});
