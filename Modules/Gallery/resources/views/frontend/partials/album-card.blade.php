@php $cover = $album->coverPhoto(); @endphp
<a href="{{ route('gallery.album', updateUrlParams([$album->slug])) }}" @if ($active) aria-current="page" @endif
   class="group block overflow-hidden rounded-2xl border bg-surface {{ $active ? 'border-accent ring-2 ring-accent' : 'border-border' }}">
    @if ($cover)
        <img src="{{ $cover->thumb_url }}" alt="" width="600" height="600" loading="lazy" decoding="async" class="aspect-square w-full object-cover transition group-hover:opacity-90">
    @else
        <span aria-hidden="true" class="flex aspect-square w-full items-center justify-center bg-primary-soft text-primary">
            <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"></rect><circle cx="9" cy="9" r="1.6"></circle><path d="m21 15-5-5L5 21"></path></svg>
        </span>
    @endif
    <span class="block p-3.5">
        <span class="block font-bold leading-snug text-text-strong">{{ $album->title }}</span>
        <span class="mt-0.5 block text-sm text-text-muted">{{ collect([$album->album_date?->format('M Y'), trans_choice('gallery::frontend.photos', $album->photos_count)])->filter()->implode(' · ') }}</span>
    </span>
</a>
