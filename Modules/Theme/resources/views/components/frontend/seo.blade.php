@props(['title' => '', 'description' => null, 'image' => null, 'canonical' => null, 'noindex' => false, 'type' => 'website', 'site' => null])
@php
    $site = \Modules\Theme\Support\SiteLayoutData::resolve($site ?? []);
    $siteName = $site['name'];
    $fullTitle = $title !== '' ? $title.' | '.$siteName : $siteName;
    $description = $description ?: \Modules\Theme\Support\SiteLayoutData::setting('meta_description', '');
    $canonical = $canonical ?: url()->current();
    $imageUrl = $image ?: ($site['logo'] ?? null);
    $imageUrl = $imageUrl ? (\Illuminate\Support\Str::startsWith($imageUrl, ['http://', 'https://']) ? $imageUrl : url($imageUrl)) : null;
@endphp
<title>{{ $fullTitle }}</title>
@if ($description)
    <meta name="description" content="{{ $description }}">
@endif
<link rel="canonical" href="{{ $canonical }}">
@if ($noindex)
    <meta name="robots" content="noindex, nofollow">
@endif
<meta name="theme-color" content="#0F2A44">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $title !== '' ? $title : $siteName }}">
@if ($description)
    <meta property="og:description" content="{{ $description }}">
@endif
<meta property="og:url" content="{{ $canonical }}">
@if ($imageUrl)
    <meta property="og:image" content="{{ $imageUrl }}">
@endif
<meta name="twitter:card" content="{{ $imageUrl ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $title !== '' ? $title : $siteName }}">
@if ($description)
    <meta name="twitter:description" content="{{ $description }}">
@endif
@if ($imageUrl)
    <meta name="twitter:image" content="{{ $imageUrl }}">
@endif
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
