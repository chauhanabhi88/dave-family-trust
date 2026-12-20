@php
    $captchaService = app(\Modules\Core\Services\SimpleCaptcha::class);
@endphp
@if ($captchaService->isEnabled())
    @php
        $captchaIsMath = $captchaService->type() === \Modules\Core\Services\SimpleCaptcha::TYPE_MATH;
        $captchaImageUrl = route('core.captcha.image', ['form' => $form]);
    @endphp
    <div class="captcha-field" x-data="{ stamp: 0 }">
        <label for="captcha-{{ $form }}">{{ trans('core::core.labels.captcha') }}</label>
        <div class="captcha-field__challenge">
            <img src="{{ $captchaImageUrl }}"
                 :src="stamp ? '{{ $captchaImageUrl }}?t=' + stamp : '{{ $captchaImageUrl }}'"
                 width="{{ \Modules\Core\Services\SimpleCaptcha::WIDTH }}"
                 height="{{ \Modules\Core\Services\SimpleCaptcha::HEIGHT }}"
                 alt="{{ trans($captchaIsMath ? 'core::core.labels.captcha_alt_math' : 'core::core.labels.captcha_alt_code') }}">
            <button type="button" x-on:click="stamp = Date.now()"
                    aria-label="{{ trans('core::core.labels.captcha_refresh') }}"
                    title="{{ trans('core::core.labels.captcha_refresh') }}">&#8635;</button>
        </div>
        <input type="text" name="captcha" id="captcha-{{ $form }}"
               inputmode="{{ $captchaIsMath ? 'numeric' : 'text' }}"
               autocomplete="off" maxlength="6" required>
        <small class="captcha-field__help">{{ trans('core::core.labels.captcha_help') }}</small>
        @if (isset($errors) && $errors->has('captcha'))
            <span class="captcha-field__error" role="alert">{{ $errors->first('captcha') }}</span>
        @endif
    </div>
@endif
