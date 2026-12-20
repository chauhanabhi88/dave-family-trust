@props(['title', 'text' => null])
<div {{ $attributes->class(['rounded-2xl border border-dashed border-border-strong bg-surface px-6 py-14 text-center']) }}>
    <span aria-hidden="true" class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-primary-soft text-primary">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"></rect><path d="M3 10h18"></path></svg>
    </span>
    <h2 class="text-xl">{{ $title }}</h2>
    @if ($text)
        <p class="mx-auto mt-2 max-w-md text-text-muted">{{ $text }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
