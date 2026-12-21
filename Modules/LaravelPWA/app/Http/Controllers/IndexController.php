<?php

namespace Modules\LaravelPWA\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\LaravelPWA\Services\ManifestService;
use Modules\LaravelPWA\Services\PwaIconService;
use Modules\LaravelPWA\Services\ServiceWorkerBuilder;
use Modules\LaravelPWA\Support\PwaSettings;
use Modules\Website\Services\SiteMenu;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class IndexController extends Controller
{
    public function manifestJson(): JsonResponse
    {
        return response()->json((new ManifestService)->generate(), 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function serviceWorker(): Response
    {
        // Switched off in Settings: hand installed apps a worker that removes itself.
        if (PwaSettings::enabled()) {
            $builder = new ServiceWorkerBuilder;
            $script = view('laravelpwa::serviceworker', [
                'version' => $builder->version(),
                'offline' => $builder->offlineUrl(),
                'precache' => $builder->precache(),
                'never' => $builder->never(),
                'publicPages' => $builder->publicPages(),
                'donation' => $builder->donationPattern(),
            ]);
        } else {
            $script = view('laravelpwa::serviceworker-off');
        }

        return response($script->render(), 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function icon(string $size): BinaryFileResponse
    {
        return response()->file((new PwaIconService)->path($size), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function offline(): Response
    {
        return response(view('laravelpwa::offline', [
            'message' => PwaSettings::offlineMessage(),
            'siteName' => PwaSettings::appName(),
            'logo' => (new ServiceWorkerBuilder)->logo() ?: (new PwaIconService)->url('192'),
            'links' => $this->offlineLinks(),
        ])->render(), 200, ['Cache-Control' => 'no-cache']);
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    protected function offlineLinks(): array
    {
        $knowledge = null;
        try {
            $knowledge = app(SiteMenu::class)->knowledgeLinks()->first();
        } catch (Throwable) {
            // No database: the offline page goes without the Knowledge link.
        }

        return array_values(array_filter([
            ['label' => 'Home', 'url' => '/'],
            $knowledge ? ['label' => 'Knowledge', 'url' => $knowledge['url']] : null,
            ['label' => 'Gallery', 'url' => '/gallery'],
            ['label' => 'Contact Us', 'url' => '/contact-us'],
            ['label' => 'Donation', 'url' => '/donation'],
        ]));
    }
}
