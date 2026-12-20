@props(['active' => null, 'links' => null])
@php
    $links ??= \Modules\Theme\Support\SiteLayoutData::quickLinks();
@endphp
<aside aria-labelledby="quick-links-heading" class="w-full rounded-2xl border border-border bg-surface p-5 lg:w-[260px] lg:shrink-0">
    <h2 id="quick-links-heading" class="mb-3 text-xs font-bold uppercase tracking-[0.1em] text-text-subtle">Quick links</h2>
    <ul class="flex flex-col gap-1">
        @foreach ($links as $link)
            @php $current = ($active && $active === ($link['key'] ?? $link['label'])) || \Modules\Theme\Support\SiteLayoutData::isActive($link['routes'] ?? []); @endphp
            <li>
                <a href="{{ $link['url'] }}" @if ($current) aria-current="page" @endif
                   class="block rounded-xl px-3.5 py-3 text-[15px] font-semibold {{ $current ? 'bg-accent-soft text-accent-ink' : 'text-text-strong hover:bg-primary-soft' }}">{{ $link['label'] }}</a>
            </li>
        @endforeach
    </ul>
</aside>
