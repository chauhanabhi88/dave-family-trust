@php
    use Modules\Theme\Support\SiteLayoutData;

    $site = SiteLayoutData::resolve($site ?? []);
    $pageTitle = trim($__env->yieldContent('title')) ?: ($title ?? '');
    $pageDescription = trim($__env->yieldContent('description')) ?: ($description ?? null);
    $pageImage = trim($__env->yieldContent('seo_image')) ?: ($image ?? null);
    $pageCanonical = trim($__env->yieldContent('canonical')) ?: ($canonical ?? null);
    $pageNoindex = trim($__env->yieldContent('noindex')) !== '' || ! empty($noindex);
    $pwaMetaAvailable = \Nwidart\Modules\Facades\Module::isEnabled('LaravelPWA') && view()->exists('laravelpwa::meta');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-theme::frontend.seo :title="$pageTitle" :description="$pageDescription" :image="$pageImage" :canonical="$pageCanonical" :noindex="$pageNoindex" :site="$site" />
    @fonts
    @vite(['resources/css/frontend.css', 'resources/js/frontend.js'])
    @if ($pwaMetaAvailable)
        @include('laravelpwa::meta')
    @endif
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
