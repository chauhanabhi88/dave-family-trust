{{-- Kept by the service worker: no session, no member data, nothing from Vite. --}}
@extends('theme::layouts.frontend.minimal')

@section('title', 'You are offline')

@section('content')
    <img src="{{ $logo }}" alt="{{ $siteName }}" width="96" height="96" style="max-width:100%;height:auto;max-height:96px;object-fit:contain">
    <h1>You are offline</h1>
    <p id="offline-message">{{ $message }}</p>
    <p id="offline-donate" hidden><strong>Connect to the internet to donate.</strong></p>
    <p><a class="button" href="" onclick="location.reload(); return false;">Try again</a></p>
    <nav aria-label="Pages">
        @foreach ($links as $link)
            <a href="{{ $link['url'] }}" style="display:inline-block;padding:10px;color:#0F2A44;font-weight:600">{{ $link['label'] }}</a>
        @endforeach
    </nav>
    <script>
        if (/^\/donation\/?$/.test(window.location.pathname)) {
            document.getElementById('offline-donate').hidden = false;
        }
    </script>
@endsection
