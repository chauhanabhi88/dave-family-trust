@props(['name', 'label', 'type' => 'text', 'required' => false, 'value' => null, 'help' => null])
@php $errors ??= new \Illuminate\Support\ViewErrorBag; @endphp
@php $id = $attributes->get('id', $name); @endphp
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-bold text-text-strong">{{ $label }}@if ($required)<span class="text-danger" aria-hidden="true"> *</span>@endif</label>
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ old($name, $value) }}" @required($required)
           @if ($help || $errors->has($name)) aria-describedby="{{ $help ? $id.'-help ' : '' }}{{ $errors->has($name) ? $name.'-error' : '' }}" @endif
           @if ($errors->has($name)) aria-invalid="true" @endif
           {{ $attributes->except('id')->class(['block min-h-[48px] w-full rounded-md border bg-surface px-3.5 text-base text-text placeholder:text-text-subtle', $errors->has($name) ? 'border-danger' : 'border-border-strong']) }}>
    @if ($help)
        <p id="{{ $id }}-help" class="mt-1.5 text-sm text-text-subtle">{{ $help }}</p>
    @endif
    <x-theme::frontend.form.error :name="$name" />
</div>
