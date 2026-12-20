<?php

namespace Modules\Website\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Website\Models\VisitorSession;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Counts public page views per session for the "visitors online" pill. It stores a SHA-256 of
 * the session id (no IP address, no user agent) and writes at most once a minute per session.
 */
class TrackVisitor
{
    /**
     * Paths that are never visitors: the admin, APIs, assets and the PWA plumbing.
     *
     * @var list<string>
     */
    protected array $skip = [
        'api/*', 'webhooks/*', 'visitors-online', 'captcha/*', 'build/*', 'storage/*', 'modules/*',
        'serviceworker.js', 'manifest.json', 'offline', 'pwa/*', 'robots.txt', 'sitemap.xml', '_debugbar/*', '_ignition/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->shouldTrack($request, $response)) {
                $this->touch($request);
            }
        } catch (Throwable) {
            // Counting visitors must never break a page.
        }

        return $response;
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax() || $response->getStatusCode() >= 400) {
            return false;
        }

        $adminPrefix = trim((string) config('core.admin-prefix'), '/');
        if ($adminPrefix !== '' && ($request->is($adminPrefix) || $request->is($adminPrefix.'/*'))) {
            return false;
        }

        if ($request->is(...$this->skip)) {
            return false;
        }

        return ! preg_match('/bot|crawl|spider|slurp|preview/i', (string) $request->userAgent());
    }

    protected function touch(Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $session = $request->session();
        $seenAt = (int) $session->get('visitor_seen_at', 0);
        if ($seenAt && now()->timestamp - $seenAt < 60) {
            return;
        }

        $now = now();
        VisitorSession::upsert(
            [['session_hash' => hash('sha256', $session->getId()), 'last_seen_at' => $now, 'created_at' => $now]],
            ['session_hash'],
            ['last_seen_at']
        );

        $session->put('visitor_seen_at', $now->timestamp);
    }
}
