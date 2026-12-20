@extends('theme::layouts.frontend.minimal')

@section('title', 'Something went wrong')

@section('content')
    <p class="code">500</p>
    <h1>Something went wrong on our side</h1>
    <p>We have been notified. Please try again in a little while.</p>
    <a class="button" href="/">Go to the home page</a>
@endsection
