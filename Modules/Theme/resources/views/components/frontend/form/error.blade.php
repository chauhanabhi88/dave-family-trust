@props(['name'])
@php $errors ??= new \Illuminate\Support\ViewErrorBag; @endphp
@error($name)
    <p id="{{ $name }}-error" role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p>
@enderror
