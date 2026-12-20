@props(['name', 'label', 'required' => false, 'value' => null, 'help' => null, 'rows' => 5])
@php $errors ??= new \Illuminate\Support\ViewErrorBag; @endphp
@php $id = $attributes->get('id', $name); @endphp
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-bold text-text-strong">{{ $label }}@if ($required)<span class="text-danger" aria-hidden="true"> *</span>@endif</label>
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" @required($required)
              @if ($help || $errors->has($name)) aria-describedby="{{ $help ? $id.'-help ' : '' }}{{ $errors->has($name) ? $name.'-error' : '' }}" @endif
              @if ($errors->has($name)) aria-invalid="true" @endif
              {{ $attributes->except('id')->class(['block w-full rounded-md border bg-surface px-3.5 py-3 text-base text-text placeholder:text-text-subtle', $errors->has($name) ? 'border-danger' : 'border-border-strong']) }}>{{ old($name, $value) }}</textarea>
    @if ($help)
        <p id="{{ $id }}-help" class="mt-1.5 text-sm text-text-subtle">{{ $help }}</p>
    @endif
    <x-theme::frontend.form.error :name="$name" />
</div>
