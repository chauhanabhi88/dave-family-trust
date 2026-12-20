@props(['name', 'label', 'required' => false, 'help' => null, 'accept' => 'image/*', 'maxMb' => 5, 'preview' => true])
@php $errors ??= new \Illuminate\Support\ViewErrorBag; @endphp
@php $id = $attributes->get('id', $name); @endphp
<div x-data="fileInputPreview({ maxMb: {{ (int) $maxMb }} })">
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-bold text-text-strong">{{ $label }}@if ($required)<span class="text-danger" aria-hidden="true"> *</span>@endif</label>
    <input type="file" name="{{ $name }}" id="{{ $id }}" accept="{{ $accept }}" @required($required) @change="pick($event)"
           @if ($help || $errors->has($name)) aria-describedby="{{ $help ? $id.'-help ' : '' }}{{ $errors->has($name) ? $name.'-error' : '' }}" @endif
           {{ $attributes->except('id')->class(['block w-full rounded-md border border-dashed bg-surface-subtle p-3 text-sm text-text file:mr-4 file:rounded-md file:border-0 file:bg-primary file:px-4 file:py-2.5 file:font-bold file:text-white', $errors->has($name) ? 'border-danger' : 'border-border-strong']) }}>
    @if ($preview)
        <img x-show="previewUrl" x-cloak :src="previewUrl" alt="Preview of the chosen file" class="mt-3 max-h-48 rounded-lg border border-border">
    @endif
    <p x-show="error" x-cloak x-text="error" role="alert" class="mt-1.5 text-sm font-medium text-danger"></p>
    @if ($help)
        <p id="{{ $id }}-help" class="mt-1.5 text-sm text-text-subtle">{{ $help }}</p>
    @endif
    <x-theme::frontend.form.error :name="$name" />
</div>
