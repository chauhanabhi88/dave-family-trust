@props(['title' => '', 'description' => null, 'image' => null, 'canonical' => null, 'noindex' => false, 'type' => 'website', 'site' => null])
@php
    $site = \Modules\Theme\Support\SiteLayoutData::resolve($site ?? []);
    $siteName = $site['name'];
    // A page without a title of its own (the home page) is "{site} — {tagline}".
    $tagline = (string) ($site['tagline'] ?? '');
    $homeTitle = $tagline !== '' ? $siteName.' — '.$tagline : $siteName;
    $fullTitle = $title !== '' ? $title.' | '.$siteName : $homeTitle;
    $socialTitle = $title !== '' ? $title : $homeTitle;
    $description = $description ?: \Modules\Theme\Support\SiteLayoutData::setting('default_meta_description', '');
    $canonical = $canonical ?: url()->current();
    $imageUrl = $image ?: (\Modules\Theme\Support\SiteLayoutData::uploadedImageUrl('default_share_image') ?: ($site['logo'] ?? null));
    $favicons = $site['favicons'] ?? [];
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
<meta property="og:title" content="{{ $socialTitle }}">
@if ($description)
    <meta property="og:description" content="{{ $description }}">
@endif
<meta property="og:url" content="{{ $canonical }}">
@if ($imageUrl)
    <meta property="og:image" content="{{ $imageUrl }}">
@endif
<meta name="twitter:card" content="{{ $imageUrl ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $socialTitle }}">
@if ($description)
    <meta name="twitter:description" content="{{ $description }}">
@endif
@if ($imageUrl)
    <meta name="twitter:image" content="{{ $imageUrl }}">
@endif
<link rel="icon" href="{{ $favicons['icon'] ?? asset('favicon.ico') }}" sizes="any">
@if (! empty($favicons['png']))
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $favicons['png'] }}">
@endif
@if (! empty($favicons['apple']))
    <link rel="apple-touch-icon" href="{{ $favicons['apple'] }}">
@endif
