@extends('theme::layouts.backend.master')

@section('title')
{{ trans('gallery::gallery_photo.titles.head') }}: {{ $album->title }}
@endsection

@php
    $canUpload = auth()->user()->can('admin.gallery_photo.create');
    $canEdit = auth()->user()->can('admin.gallery_photo.edit');
    $canDelete = auth()->user()->can('admin.gallery_photo.delete');
    $maxSize = round($maxBytes / 1048576, 1);
@endphp

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-7">
            <h4 class="page-title">{{ trans('gallery::gallery_photo.titles.head') }}: {{ $album->title }}</h4>
        </div>
        <div class="col-sm-5 btn-right">
            <div class="float-right">
                <a class="btn btn-secondary btn-fw" href="{{ route('admin.gallery_album.index', updateUrlParams()) }}">{{ trans('gallery::gallery_photo.labels.back') }}</a>
                @if ($album->status == config('core.enabled') && Route::has('gallery.album'))
                    <a class="btn btn-secondary btn-fw" href="{{ route('gallery.album', updateUrlParams([$album->slug])) }}" target="_blank" rel="noopener">{{ trans('gallery::gallery_photo.labels.view') }}</a>
                @endif
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
<style>
    #photo-drop { border: 2px dashed #b9c0c9; border-radius: 8px; padding: 28px; text-align: center; }
    #photo-drop.is-over { border-color: #2196f3; background: #eef6ff; }
    #photo-grid { display: flex; flex-wrap: wrap; margin: 0 -6px; padding: 0; list-style: none; }
    #photo-grid li { width: 200px; margin: 6px; border: 1px solid #dee2e6; border-radius: 6px; padding: 8px; background: #fff; }
    #photo-grid li.is-cover { border-color: #f59e0b; box-shadow: 0 0 0 2px #f59e0b; }
    #photo-grid img { width: 100%; aspect-ratio: 1; object-fit: cover; cursor: move; border-radius: 4px; }
    #photo-grid li.is-cover .js-cover i { color: #f59e0b; }
    #photo-grid .ui-sortable-placeholder { visibility: visible !important; border: 2px dashed #b9c0c9; background: #f8f9fa; }
    #photo-queue .progress { height: 6px; }
</style>

<div class="card card-info card-outline">
    <div class="card-body" id="photo-manager"
         data-csrf="{{ csrf_token() }}"
         data-upload-url="{{ route('admin.gallery_photo.upload', updateUrlParams([$album->id])) }}"
         data-sort-url="{{ route('admin.gallery_photo.sort', updateUrlParams([$album->id])) }}"
         data-mass-delete-url="{{ route('admin.gallery_photo.mass_delete', updateUrlParams([$album->id])) }}"
         data-max-bytes="{{ $maxBytes }}"
         data-max-size="{{ $maxSize }}"
         data-can-sort="{{ $canEdit ? 1 : 0 }}"
         data-messages="{{ json_encode(trans('gallery::gallery_photo.upload') + trans('gallery::gallery_photo.messages')) }}">

        @if ($canUpload)
            @if ($serverLimited)
                <div class="alert alert-warning">{{ trans('gallery::gallery_photo.upload.server_limit', ['size' => $maxSize]) }}</div>
            @endif
            <div id="photo-drop">
                <p class="mb-2">{{ trans('gallery::gallery_photo.upload.drop') }}</p>
                <label class="btn btn-primary mb-2" for="photo-files">{{ trans('gallery::gallery_photo.upload.choose') }}</label>
                <input type="file" id="photo-files" class="sr-only" multiple accept="image/jpeg,image/png,image/webp">
                <div class="small text-muted">{{ trans('gallery::gallery_photo.upload.help', ['size' => $maxSize]) }}</div>
            </div>
            <ul id="photo-queue" class="list-group mt-3"></ul>
            <p id="photo-summary" class="font-weight-bold mt-2" role="status"></p>
        @endif

        <div class="d-flex justify-content-between align-items-center my-3">
            <span class="text-muted">{{ trans('gallery::gallery_photo.messages.hint') }}</span>
            @if ($canDelete)
                <span>
                    <label class="mr-3 mb-0"><input type="checkbox" id="photo-select-all"> {{ trans('gallery::gallery_photo.labels.select_all') }}</label>
                    <button type="button" class="btn btn-danger btn-sm" id="photo-delete-selected">{{ trans('gallery::gallery_photo.labels.delete_selected') }}</button>
                </span>
            @endif
        </div>

        <p id="photo-empty" class="text-muted {{ $photos->isEmpty() ? '' : 'd-none' }}">{{ trans('gallery::gallery_photo.messages.empty') }}</p>
        <ul id="photo-grid">
            @foreach ($photos as $photo)
                @include('gallery::backend.photos.tile', ['photo' => $photo])
            @endforeach
        </ul>

        <template id="photo-tile">
            @include('gallery::backend.photos.tile', ['photo' => null])
        </template>
    </div>
</div>
@stop
