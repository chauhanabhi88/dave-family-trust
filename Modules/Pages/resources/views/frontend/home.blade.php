@extends('theme::layouts.frontend.app')

@section('title', trans('pages::front_pages.titles.homepage'))

@section('content')
    @foreach ($sectionOrder ?? config('website.home_sections') as $section)
        @include('website::frontend.home.'.str_replace('_', '-', $section))
    @endforeach
@endsection
