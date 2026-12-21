@extends('theme::layouts.frontend.app')

{{-- No title of its own: the layout uses "{site name} — {tagline}". Shared links show the first slide. --}}
@php
    $firstSlide = ($slides ?? collect())->first(fn ($slide) => filled($slide->image));
@endphp
@if ($firstSlide)
    @section('seo_image', \Illuminate\Support\Facades\Storage::disk('public')->url('banner/'.$firstSlide->image))
@endif

@section('content')
    @foreach ($sectionOrder ?? config('website.home_sections') as $section)
        @include('website::frontend.home.'.str_replace('_', '-', $section))
    @endforeach
@endsection
