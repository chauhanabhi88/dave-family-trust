@props(['tone' => 'accent'])
@php
    $tones = [
        'accent' => 'bg-accent-soft text-accent-ink',
        'neutral' => 'bg-chip text-text-strong',
        'primary' => 'bg-primary-soft text-primary',
        'success' => 'bg-success-soft text-success',
        'danger' => 'bg-danger-soft text-danger',
        'warning' => 'bg-warning-soft text-warning',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-full px-3 py-1 text-xs font-bold', $tones[$tone] ?? $tones['accent']]) }}>{{ $slot }}</span>
