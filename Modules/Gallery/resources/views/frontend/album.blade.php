@extends('theme::layouts.frontend.app')

@section('title', $album->title)
@section('description', $album->meta_description ?: trans('gallery::frontend.description'))
@if ($cover)
    @section('seo_image', $cover->url)
@endif

@section('content')
    <x-theme::frontend.page-header :title="$album->title" :breadcrumbs="[['Home', '/'], [trans('gallery::frontend.title'), route('gallery.index', updateUrlParams())], [$album->title]]" />

    <div class="container-site py-10">
        @if ($albums->count() > 1)
            <nav aria-label="{{ trans('gallery::frontend.albums') }}" class="mb-8 overflow-x-auto pb-2">
                <ul role="list" class="flex gap-4">
                    @foreach ($albums as $item)
                        <li class="w-40 shrink-0 p-0.5">@include('gallery::frontend.partials.album-card', ['album' => $item, 'active' => $item->id === $album->id])</li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($album->description)
            <p class="mb-6 max-w-3xl text-text-muted">{!! nl2br(e($album->description)) !!}</p>
        @endif

        @include('gallery::frontend.partials.photo-grid', ['photos' => $photos])
    </div>
@endsection
