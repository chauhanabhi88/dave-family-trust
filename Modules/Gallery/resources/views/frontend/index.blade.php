@extends('theme::layouts.frontend.app')

@section('title', trans('gallery::frontend.title'))
@section('description', trans('gallery::frontend.description'))

@section('content')
    <x-theme::frontend.page-header :title="trans('gallery::frontend.title')" :breadcrumbs="[['Home', '/'], [trans('gallery::frontend.title')]]" />

    <div class="container-site py-10">
        @if ($albums->isEmpty())
            <x-theme::frontend.empty-state :title="trans('gallery::frontend.empty')" :text="trans('gallery::frontend.empty_text')" />
        @else
            <h2 class="mb-4 text-2xl">{{ trans('gallery::frontend.albums') }}</h2>
            <ul role="list" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($albums as $album)
                    <li>@include('gallery::frontend.partials.album-card', ['album' => $album, 'active' => false])</li>
                @endforeach
            </ul>

            <section class="mt-12" aria-labelledby="latest-album">
                <h2 id="latest-album" class="mb-1 text-2xl">{{ $first->title }}</h2>
                @include('gallery::frontend.partials.photo-grid', ['photos' => $photos])
            </section>
        @endif
    </div>
@endsection
