@can('admin.gallery_photo.index')
    <a href="{{ route('admin.gallery_photo.index', updateUrlParams([$model->id])) }}" class="btn"><span data-placement="right" data-toggle="tooltip" title="{{ trans('gallery::gallery_album.labels.photos') }}"><i class="fas fa-images"></i></span></a>
@endcan
