@props(['name', 'label', 'options' => [], 'required' => false, 'value' => null, 'help' => null, 'placeholder' => null])
@php $errors ??= new \Illuminate\Support\ViewErrorBag; @endphp
@php
    $id = $attributes->get('id', $name);
    $current = (string) old($name, $value);
@endphp
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-bold text-text-strong">{{ $label }}@if ($required)<span class="text-danger" aria-hidden="true"> *</span>@endif</label>
    <select name="{{ $name }}" id="{{ $id }}" @required($required)
            @if ($help || $errors->has($name)) aria-describedby="{{ $help ? $id.'-help ' : '' }}{{ $errors->has($name) ? $name.'-error' : '' }}" @endif
            @if ($errors->has($name)) aria-invalid="true" @endif
            {{ $attributes->except('id')->class(['block min-h-[48px] w-full rounded-md border bg-surface px-3 text-base text-text', $errors->has($name) ? 'border-danger' : 'border-border-strong']) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @if ($help)
        <p id="{{ $id }}-help" class="mt-1.5 text-sm text-text-subtle">{{ $help }}</p>
    @endif
    <x-theme::frontend.form.error :name="$name" />
</div>
