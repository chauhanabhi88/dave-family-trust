@props(['form'])
@php $errors ??= new \Illuminate\Support\ViewErrorBag; @endphp
@php
    $captcha = app(\Modules\Core\Services\SimpleCaptcha::class);
@endphp
@if ($captcha->isEnabled())
    @php
        $isMath = $captcha->type() === \Modules\Core\Services\SimpleCaptcha::TYPE_MATH;
        $imageUrl = route('core.captcha.image', ['form' => $form]);
    @endphp
    <div x-data="{ stamp: 0 }">
        <label for="captcha-{{ $form }}" class="mb-1.5 block text-sm font-bold text-text-strong">{{ trans('core::core.labels.captcha') }}<span class="text-danger" aria-hidden="true"> *</span></label>
        <div class="flex flex-wrap items-center gap-3">
            <img src="{{ $imageUrl }}" :src="stamp ? '{{ $imageUrl }}?t=' + stamp : '{{ $imageUrl }}'"
                 width="{{ \Modules\Core\Services\SimpleCaptcha::WIDTH }}" height="{{ \Modules\Core\Services\SimpleCaptcha::HEIGHT }}"
                 alt="{{ trans($isMath ? 'core::core.labels.captcha_alt_math' : 'core::core.labels.captcha_alt_code') }}" class="rounded-md border border-border-strong bg-white">
            <button type="button" @click="stamp = Date.now()" aria-label="{{ trans('core::core.labels.captcha_refresh') }}" title="{{ trans('core::core.labels.captcha_refresh') }}"
                    class="inline-flex size-11 items-center justify-center rounded-md border border-border-strong text-xl text-primary hover:bg-primary-soft">&#8635;</button>
            <input type="text" name="captcha" id="captcha-{{ $form }}" inputmode="{{ $isMath ? 'numeric' : 'text' }}" autocomplete="off" maxlength="6" required
                   @if ($errors->has('captcha')) aria-invalid="true" aria-describedby="captcha-{{ $form }}-error" @endif
                   class="block min-h-[48px] w-32 rounded-md border bg-surface px-3.5 text-base {{ $errors->has('captcha') ? 'border-danger' : 'border-border-strong' }}">
        </div>
        <p class="mt-1.5 text-sm text-text-subtle">{{ trans('core::core.labels.captcha_help') }}</p>
        @error('captcha')
            <p id="captcha-{{ $form }}-error" role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>
@endif
