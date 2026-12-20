@props(['photo' => null, 'name', 'subtitle' => null, 'phone' => null, 'href' => null])
<article {{ $attributes->class(['flex flex-col items-center gap-3 rounded-2xl border border-border bg-surface p-5 text-center']) }}>
    <x-theme::frontend.avatar :src="$photo" :name="$name" :size="96" />
    <div class="min-w-0">
        <h3 class="text-lg leading-snug">
            @if ($href)
                <a href="{{ $href }}" class="hover:underline">{{ $name }}</a>
            @else
                {{ $name }}
            @endif
        </h3>
        @if ($subtitle)
            <p class="text-sm text-text-muted">{{ $subtitle }}</p>
        @endif
        @if ($phone)
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="mt-1 inline-block text-sm font-semibold text-accent-ink hover:underline">{{ $phone }}</a>
        @endif
    </div>
</article>
