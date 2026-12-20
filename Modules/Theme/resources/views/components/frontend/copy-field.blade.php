@props(['label', 'value', 'mono' => false])
<div x-data="copyText(@js((string) $value))" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-surface-subtle px-4 py-3">
    <div class="min-w-0">
        <p class="text-xs font-bold uppercase tracking-[0.08em] text-text-subtle">{{ $label }}</p>
        <p class="break-all text-[17px] font-semibold text-text {{ $mono ? 'font-mono' : '' }}">{{ $value }}</p>
    </div>
    <div class="flex items-center gap-2">
        <span class="text-sm font-semibold text-success" x-show="copied" x-cloak aria-live="polite">Copied</span>
        <button type="button" @click="copy()" class="min-h-[44px] rounded-md border border-border-strong bg-surface px-4 text-sm font-bold text-primary hover:bg-primary-soft">
            Copy<span class="sr-only"> {{ $label }}</span>
        </button>
    </div>
</div>
