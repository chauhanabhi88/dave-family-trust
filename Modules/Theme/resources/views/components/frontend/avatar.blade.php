@props(['src' => null, 'name' => '', 'size' => 64])
@php
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp
@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" width="{{ $size }}" height="{{ $size }}" loading="lazy" {{ $attributes->class(['rounded-full object-cover']) }} style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <svg role="img" aria-label="{{ $name }}" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 64 64" {{ $attributes->class(['rounded-full']) }}>
        <rect width="64" height="64" fill="#EEF2F6"></rect>
        @if ($initials !== '')
            <text x="32" y="32" text-anchor="middle" dominant-baseline="central" font-family="Plus Jakarta Sans, sans-serif" font-weight="700" font-size="22" fill="#0F2A44">{{ $initials }}</text>
        @else
            <circle cx="32" cy="25" r="10" fill="#98A2B3"></circle>
            <path d="M12 56c2-11 10-16 20-16s18 5 20 16" fill="#98A2B3"></path>
        @endif
    </svg>
@endif
