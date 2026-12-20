@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'size' => 'md'])
@php
    $variants = [
        'primary' => 'bg-primary text-white hover:bg-primary-ink',
        'accent' => 'bg-accent text-white hover:bg-accent-ink',
        'outline' => 'border border-border-strong bg-surface text-text-strong hover:bg-primary-soft',
        'ghost' => 'text-text-strong hover:bg-primary-soft',
        'danger' => 'bg-danger text-white hover:opacity-90',
    ];
    $sizes = ['md' => 'min-h-[48px] px-5 text-[15px]', 'lg' => 'min-h-[52px] px-6 text-base', 'xl' => 'min-h-[58px] px-8 text-lg'];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-lg font-bold transition-colors disabled:cursor-not-allowed disabled:opacity-60 '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
