@props(['title', 'subtitle' => null, 'url', 'size' => null])
<div class="flex items-center gap-4 rounded-xl border border-border bg-surface p-4">
    <span aria-hidden="true" class="flex size-12 shrink-0 items-center justify-center rounded-md bg-accent-soft text-xs font-bold text-accent-ink">PDF</span>
    <div class="min-w-0 flex-1">
        <p class="truncate font-semibold text-text">{{ $title }}</p>
        @if ($subtitle || $size)
            <p class="text-sm text-text-muted">{{ collect([$subtitle, $size])->filter()->implode(' · ') }}</p>
        @endif
    </div>
    <a href="{{ $url }}" download class="shrink-0 rounded-md bg-primary px-4 py-2.5 text-sm font-bold text-white hover:bg-primary-ink">
        Download<span class="sr-only"> {{ $title }}</span>
    </a>
</div>
