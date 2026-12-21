{{--
    Full-screen photo viewer. Place inside an element with x-data="lightbox" that also holds the
    thumbnails (data-lightbox-src, data-lightbox-caption, @click.prevent="show(n, $event)").
--}}
@props(['label', 'closeLabel', 'previousLabel', 'nextLabel'])
<div x-show="open" x-cloak x-trap.noscroll="open" role="dialog" aria-modal="true" aria-label="{{ $label }}"
     class="fixed inset-0 z-[90] flex items-center justify-center bg-black/90 p-4"
     @click.self="close()"
     @keydown.escape.window="open && close()"
     @keydown.arrow-right.window="open && next()"
     @keydown.arrow-left.window="open && prev()"
     @touchstart.passive="touchStart($event)"
     @touchend.passive="touchEnd($event)">
    <button type="button" @click="close()" aria-label="{{ $closeLabel }}" class="absolute right-3 top-3 flex size-12 items-center justify-center rounded-full bg-white/10 text-3xl text-white hover:bg-white/20">&times;</button>

    <button type="button" x-show="items.length > 1" @click="prev()" aria-label="{{ $previousLabel }}" class="absolute left-2 top-1/2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-3xl text-white hover:bg-white/20">&lsaquo;</button>
    <button type="button" x-show="items.length > 1" @click="next()" aria-label="{{ $nextLabel }}" class="absolute right-2 top-1/2 flex size-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-3xl text-white hover:bg-white/20">&rsaquo;</button>

    <figure class="flex max-h-full max-w-5xl flex-col items-center gap-3" @click.self="close()">
        <img :src="open ? current.src : null" :alt="current.caption" class="max-h-[80vh] w-auto max-w-full rounded-lg object-contain">
        <figcaption class="text-center text-white" aria-live="polite">
            <span class="block text-base font-semibold" x-show="current.caption" x-text="current.caption"></span>
            <span class="block text-sm text-white/70" x-text="`${index + 1} / ${items.length}`"></span>
        </figcaption>
    </figure>
</div>
