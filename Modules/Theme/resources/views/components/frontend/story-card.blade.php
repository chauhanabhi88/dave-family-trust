@props(['image' => null, 'thumb' => null, 'alt' => '', 'fit' => 'cover', 'eyebrow' => null, 'title', 'text' => null, 'meta' => null, 'href' => null, 'external' => false])
<li class="relative w-[78%] shrink-0 snap-start sm:w-[44%] lg:w-[30%] xl:w-[23.5%]">
    <article>
        <div class="aspect-[5/6] overflow-hidden rounded-lg {{ $image ? 'bg-placeholder' : 'flex items-center justify-center bg-primary-soft' }}">
            @if ($image)
                <img src="{{ $thumb ?: $image }}" @if ($thumb) srcset="{{ $thumb }} 500w, {{ $image }} 1000w" sizes="(min-width: 1280px) 300px, (min-width: 640px) 44vw, 78vw" @endif
                     alt="{{ $alt }}" width="500" height="600" loading="lazy" decoding="async" class="size-full {{ $fit === 'contain' ? 'object-contain' : 'object-cover' }}">
            @else
                <x-theme::frontend.avatar :name="$title" :size="120" />
            @endif
        </div>
        <div class="pt-3">
            @if ($eyebrow)
                <p class="text-xs font-bold uppercase tracking-[0.08em] text-accent">{{ $eyebrow }}</p>
            @endif
            <h3 class="mt-1 text-lg leading-snug text-text">
                @if ($href)
                    <a href="{{ $href }}" @if ($external) target="_blank" rel="noopener sponsored" @endif class="hover:underline">{{ $title }}@if ($external)<span class="sr-only"> (opens in a new tab)</span>@endif</a>
                @else
                    {{ $title }}
                @endif
            </h3>
            @if ($text)
                <p class="mt-1 line-clamp-3 text-[15px] text-text-muted">{{ $text }}</p>
            @endif
            @if ($meta)
                <p class="mt-1 text-sm text-text-subtle">{{ $meta }}</p>
            @endif
        </div>
    </article>
</li>
