@props(['name', 'title'])
{{-- Open with: $dispatch('open-modal', 'name') --}}
<div x-data="{ open: false }" x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true" x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
     x-on:keydown.escape.window="open = false" x-show="open" x-cloak class="relative z-[90]" role="dialog" aria-modal="true" aria-labelledby="modal-{{ $name }}-title">
    <div class="fixed inset-0 bg-primary-ink/60" x-show="open" x-transition.opacity @click="open = false"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4" x-show="open" x-trap.noscroll="open">
        <div class="w-full max-w-lg rounded-3xl bg-surface p-6 shadow-dropdown" x-transition>
            <h2 id="modal-{{ $name }}-title" class="mb-3 text-xl">{{ $title }}</h2>
            <div class="text-text-muted">{{ $slot }}</div>
            @isset($footer)
                <div class="mt-6 flex flex-wrap justify-end gap-3">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>
