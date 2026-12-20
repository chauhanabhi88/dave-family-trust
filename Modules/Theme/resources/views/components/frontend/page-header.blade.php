@props(['title', 'breadcrumbs' => []])
@php
    $crumbs = collect($breadcrumbs)->values();
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $crumbs->map(fn ($crumb, $index) => array_filter([
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $crumb[0],
            'item' => isset($crumb[1]) ? url($crumb[1]) : null,
        ]))->all(),
    ];
@endphp
<div class="border-b border-border bg-surface">
    <div class="container-site py-8 sm:py-10">
        @if ($crumbs->isNotEmpty())
            <nav aria-label="Breadcrumb">
                <ol class="mb-4 flex flex-wrap items-center gap-2 text-sm font-semibold">
                    @foreach ($crumbs as $crumb)
                        @php $last = $loop->last; @endphp
                        <li class="flex items-center gap-2">
                            @if (! $last && isset($crumb[1]))
                                <a href="{{ $crumb[1] }}" class="rounded-full bg-chip px-3 py-1 text-text-strong hover:bg-segment">{{ $crumb[0] }}</a>
                                <span aria-hidden="true" class="text-text-subtle">&rsaquo;</span>
                            @else
                                <span @if ($last) aria-current="page" @endif class="rounded-full bg-accent-soft px-3 py-1 text-accent-ink">{{ $crumb[0] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
            <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @endif
        <h1 class="text-[32px] leading-tight sm:text-[46px]" {{ $attributes }}>{{ $title }}</h1>
    </div>
</div>
