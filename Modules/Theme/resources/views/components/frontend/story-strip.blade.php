@props(['heading', 'intro' => null, 'label'])
@php $headingId = 'strip-'.\Illuminate\Support\Str::slug($heading); @endphp
<section aria-labelledby="{{ $headingId }}" class="py-16" x-data="storyStrip">
    <div class="container-site">
        <div class="mx-auto mb-10 max-w-2xl text-center">
            <h2 id="{{ $headingId }}" class="text-[30px] sm:text-4xl">{{ $heading }}</h2>
            @if ($intro)
                <p class="mt-3 text-lg text-text-muted">{{ $intro }}</p>
            @endif
        </div>
        <div class="relative">
            <div class="mb-4 flex justify-end gap-2" x-show="overflows" x-cloak>
                <button type="button" @click="scrollByCard(-1)" :disabled="!canPrev" class="inline-flex size-12 items-center justify-center rounded-full border border-border-strong bg-surface text-primary hover:bg-primary-soft disabled:opacity-40">
                    <span class="sr-only">Previous</span>
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"></path></svg>
                </button>
                <button type="button" @click="scrollByCard(1)" :disabled="!canNext" class="inline-flex size-12 items-center justify-center rounded-full border border-border-strong bg-surface text-primary hover:bg-primary-soft disabled:opacity-40">
                    <span class="sr-only">Next</span>
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"></path></svg>
                </button>
            </div>
            <ul role="list" x-ref="track" tabindex="0" aria-label="{{ $label }}" @scroll.passive="update()" @keydown="key($event)"
                class="story-strip-track flex snap-x snap-mandatory gap-5 overflow-x-auto pb-2" :class="overflows ? '' : 'justify-center'">
                {{ $slot }}
            </ul>
        </div>
        @isset($footer)
            <div class="mt-8 text-center">{{ $footer }}</div>
        @endisset
    </div>
</section>
