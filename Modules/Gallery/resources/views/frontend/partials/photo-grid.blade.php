@if ($photos->isEmpty())
    <x-theme::frontend.empty-state :title="trans('gallery::frontend.empty_album')" />
@else
    <div x-data="lightbox">
        <p class="mb-4 text-sm font-semibold text-text-muted">{{ trans_choice('gallery::frontend.photos', $photos->count()) }} · {{ trans('gallery::frontend.select') }}</p>
        <ul role="list" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($photos as $photo)
                <li>
                    {{-- A plain link, so the photo still opens without JavaScript. --}}
                    <a href="{{ $photo->url }}" data-lightbox-src="{{ $photo->url }}" data-lightbox-caption="{{ $photo->caption }}"
                       @click.prevent="show({{ $loop->index }}, $event)" aria-label="{{ trans('gallery::frontend.open', ['number' => $loop->iteration]) }}{{ $photo->caption ? ': '.$photo->caption : '' }}"
                       class="block overflow-hidden rounded-xl border border-border">
                        <img src="{{ $photo->thumb_url }}" alt="{{ $photo->caption }}" width="600" height="600" loading="lazy" decoding="async" class="aspect-square w-full object-cover hover:opacity-90">
                    </a>
                </li>
            @endforeach
        </ul>

        <x-theme::frontend.lightbox :label="trans('gallery::frontend.viewer')" :close-label="trans('gallery::frontend.close')"
                                    :previous-label="trans('gallery::frontend.previous')" :next-label="trans('gallery::frontend.next')" />
    </div>
@endif
