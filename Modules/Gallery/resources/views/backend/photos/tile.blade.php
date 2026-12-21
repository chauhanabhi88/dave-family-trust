@php $id = $photo->id ?? '__ID__'; @endphp
<li data-id="{{ $id }}" @class(['is-cover' => $photo && $album->cover_photo_id === $photo->id])
    data-caption-url="{{ route('admin.gallery_photo.caption', updateUrlParams([$id])) }}"
    data-cover-url="{{ route('admin.gallery_photo.cover', updateUrlParams([$id])) }}"
    data-delete-url="{{ route('admin.gallery_photo.delete', updateUrlParams([$id])) }}">
    <img src="{{ $photo->thumb_url ?? '' }}" alt="{{ $photo->caption ?? '' }}" loading="lazy">
    @if ($canEdit)
        <input type="text" class="form-control form-control-sm mt-2 js-caption" value="{{ $photo->caption ?? '' }}" maxlength="255"
               placeholder="{{ trans('gallery::gallery_photo.labels.caption') }}" aria-label="{{ trans('gallery::gallery_photo.labels.caption') }}">
    @endif
    <div class="d-flex justify-content-between align-items-center mt-2">
        @if ($canDelete)
            <input type="checkbox" class="js-select" aria-label="{{ trans('gallery::gallery_photo.labels.select') }}">
        @endif
        <span class="ml-auto">
            @if ($canEdit)
                <button type="button" class="btn btn-sm js-cover" title="{{ trans('gallery::gallery_photo.labels.set_cover') }}" aria-label="{{ trans('gallery::gallery_photo.labels.set_cover') }}"><i class="fas fa-star"></i></button>
            @endif
            @if ($canDelete)
                <button type="button" class="btn btn-sm js-delete" title="{{ trans('gallery::gallery_photo.labels.delete') }}" aria-label="{{ trans('gallery::gallery_photo.labels.delete') }}"><i class="fas fa-times"></i></button>
            @endif
        </span>
    </div>
</li>
