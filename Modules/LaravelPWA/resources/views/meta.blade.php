{{-- Included in the public layout's <head>. The worker itself is registered by resources/js/frontend.js. --}}
@if (\Modules\LaravelPWA\Support\PwaSettings::enabled())
    @php($appName = \Modules\LaravelPWA\Support\PwaSettings::shortName())
    <link rel="manifest" href="{{ route('manifest', [], false) }}">
    <meta name="theme-color" content="{{ \Modules\LaravelPWA\Support\PwaSettings::themeColor() }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $appName }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ (new \Modules\LaravelPWA\Services\PwaIconService)->url('180') }}">
    @unless (\Modules\LaravelPWA\Support\PwaSettings::showInstallPrompt())
        <meta name="pwa-install-prompt" content="off">
    @endunless
@endif
