{{ normalText('gallery_album[title]', 'gallery::gallery_album.labels.title', $errors, $model->title ?? null, ['class' => 'form-control required', 'maxlength' => 255, 'data-slug' => 'source']) }}
{{ normalText('gallery_album[slug]', 'gallery::gallery_album.labels.slug', $errors, $model->slug ?? null, ['class' => 'form-control required', 'maxlength' => 191, 'data-slug' => 'target']) }}
<small class="form-text text-muted mb-3">{{ trans('gallery::gallery_album.help.slug') }}</small>
<div class="form-group">
    <label for="gallery_album_description">{{ trans('gallery::gallery_album.labels.description') }}</label>
    <textarea name="gallery_album[description]" id="gallery_album_description" class="form-control" rows="4" maxlength="2000">{{ old('gallery_album.description', $model->description ?? '') }}</textarea>
    @error('gallery_album.description')<label class="error">{{ $message }}</label>@enderror
</div>
{{ normalText('gallery_album[album_date]', 'gallery::gallery_album.labels.album_date', $errors, $model?->album_date?->format('d-m-Y'), ['class' => 'form-control jquery-datepicker']) }}
{{ normalText('gallery_album[meta_description]', 'gallery::gallery_album.labels.meta_description', $errors, $model->meta_description ?? null, ['class' => 'form-control', 'maxlength' => 255]) }}
{{ normalNumber('gallery_album[sort_order]', 'gallery::gallery_album.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('gallery_album[status]', 'gallery::gallery_album.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}

@if ($model)
    @can('admin.gallery_photo.index')
        <a class="btn btn-secondary" href="{{ route('admin.gallery_photo.index', updateUrlParams([$model->id])) }}"><i class="fas fa-images mr-1"></i>{{ trans('gallery::gallery_album.labels.photos') }}</a>
    @endcan
@else
    {{-- The slug follows the title only while the album is new: changing it later breaks links. --}}
    @push('js-stack')
    <script type="text/javascript">
        jQuery(function () {
            jQuery('[data-slug="source"]').each(function () {
                jQuery(this).slug();
            });
        });
    </script>
    @endpush
@endif
