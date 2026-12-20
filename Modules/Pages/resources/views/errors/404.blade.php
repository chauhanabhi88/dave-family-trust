@extends('theme::layouts.frontend.app')

@section('title', 'Page not found')
@section('noindex', '1')

@section('content')
    <div class="container-site py-16">
        <div class="mx-auto max-w-xl rounded-2xl border border-border bg-surface p-10 text-center">
            <p class="text-sm font-bold uppercase tracking-[0.1em] text-accent">404</p>
            <h1 class="mt-2 text-3xl text-primary">We couldn't find that page</h1>
            <p class="mt-3 text-text-muted">The link may be old or mistyped. You can go back to the home page and find what you need from there.</p>
            <a href="{{ url('/') }}" class="mt-6 inline-block rounded-md bg-primary px-6 py-3 font-bold text-white hover:bg-primary-ink">Go to the home page</a>
        </div>
    </div>
@endsection
