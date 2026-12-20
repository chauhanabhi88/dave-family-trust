<?php

namespace Modules\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Core\Services\SimpleCaptcha;

class Captcha implements ValidationRule
{
    /**
     * Run even when the field is empty, so a missing answer fails while the captcha is on.
     */
    public bool $implicit = true;

    public function __construct(public string $form) {}

    /**
     * The `captcha` rule set for a form request: empty while the captcha is off.
     *
     * @return array<int, mixed>
     */
    public static function rules(string $form): array
    {
        if (! app(SimpleCaptcha::class)->isEnabled()) {
            return ['nullable'];
        }

        return ['required', 'string', 'max:6', new self($form)];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $captcha = app(SimpleCaptcha::class);

        if (! $captcha->isEnabled()) {
            return;
        }

        if (! $captcha->isAvailable()) {
            $fail(trans('core::core.messages.captcha_unavailable'));

            return;
        }

        if (! $captcha->check($this->form, is_scalar($value) ? (string) $value : null)) {
            $fail(trans('core::core.messages.captcha_failed'));
        }
    }
}
