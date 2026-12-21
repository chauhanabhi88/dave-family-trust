{{-- Password input with a show/hide button. Pass: name, label, and optionally autocomplete and model (an Alpine x-model). --}}
@php
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $autocomplete ??= 'new-password';
    $model ??= null;
@endphp
<div x-data="passwordToggle">
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-bold text-text-strong">{{ $label }}<span class="text-danger" aria-hidden="true"> *</span></label>
    <div class="flex gap-2">
        <input type="password" x-bind:type="type" name="{{ $name }}" id="{{ $name }}" autocomplete="{{ $autocomplete }}" required @if ($model) x-model="{{ $model }}" @endif
               @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
               class="block min-h-[48px] w-full rounded-md border bg-surface px-3.5 text-base text-text {{ $errors->has($name) ? 'border-danger' : 'border-border-strong' }}">
        <button type="button" x-on:click="toggle()" x-bind:aria-pressed="visible" aria-controls="{{ $name }}"
                class="shrink-0 rounded-md border border-border-strong px-3 text-sm font-bold text-primary hover:bg-primary-soft"
                x-text="visible ? @js(trans('customer::customer.auth.hide')) : @js(trans('customer::customer.auth.show'))">{{ trans('customer::customer.auth.show') }}</button>
    </div>
    <x-theme::frontend.form.error :name="$name" />
</div>
