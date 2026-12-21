@php
    use Modules\Theme\Support\SiteLayoutData;

    $site = SiteLayoutData::resolve($site ?? []);
    // `@section('name', $value)` already escapes its value and the component escapes again,
    // so the entities are decoded here or "Terms & Conditions" reads "Terms &amp; Conditions".
    $section = fn (string $name): string => html_entity_decode(trim($__env->yieldContent($name)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $pageTitle = $section('title') ?: ($title ?? '');
    $pageDescription = $section('description') ?: ($description ?? null);
    $pageImage = $section('seo_image') ?: ($image ?? null);
    $pageCanonical = $section('canonical') ?: ($canonical ?? null);
    $pageNoindex = trim($__env->yieldContent('noindex')) !== '' || ! empty($noindex);
    $pwaMetaAvailable = \Nwidart\Modules\Facades\Module::isEnabled('LaravelPWA') && view()->exists('laravelpwa::meta');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Before the SEO tags: the app's theme colour wins over the default one. --}}
    @if ($pwaMetaAvailable)
        @include('laravelpwa::meta')
    @endif
    <x-theme::frontend.seo :title="$pageTitle" :description="$pageDescription" :image="$pageImage" :canonical="$pageCanonical" :noindex="$pageNoindex" :site="$site" />
    @fonts(['plus-jakarta-sans', 'hind-vadodara'])
    @vite(['resources/css/frontend.css', 'resources/js/frontend.js'])
    @if (session('pwa_clear'))
        <meta name="pwa-clear" content="1">
    @endif
    @stack('head')
</head>
<body class="min-h-screen bg-page font-sans text-text antialiased {{ $bodyClass ?? '' }}">
    <a href="#content" class="sr-only z-[100] rounded-md bg-accent px-4 py-2 font-semibold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>

    @include('theme::layouts.frontend.app.header', ['site' => $site])

    <x-theme::frontend.flash />

    <main id="content" tabindex="-1">
        @yield('content')
    </main>

    @include('theme::layouts.frontend.app.footer', ['site' => $site])

    <x-theme::frontend.offline-pill />
    <x-theme::frontend.pwa-install :site="$site" />

    @stack('scripts')
</body>
</html>
