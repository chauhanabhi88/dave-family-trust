<?php

namespace Modules\Website\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers for every page served through the `web` group (04 §1). A header a
 * controller has already set is left as it is.
 */
class SecurityHeaders
{
    /**
     * @var array<string, string>
     */
    protected array $headers = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ];

    /**
     * Report-only for now: a violation is written to the browser console and nothing is
     * blocked. Alpine needs 'unsafe-eval'; the fonts and scripts are all served by this site.
     *
     * @var list<string>
     */
    protected array $contentPolicy = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
        "style-src 'self' 'unsafe-inline'",
        "font-src 'self' data:",
        "img-src 'self' data: blob:",
        "connect-src 'self'",
        'frame-src https://www.google.com https://maps.google.com https://www.youtube.com https://www.youtube-nocookie.com',
        "worker-src 'self'",
        "manifest-src 'self'",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'self'",
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach ($this->headers as $name => $value) {
            $this->setIfMissing($response, $name, $value);
        }

        if (app()->isProduction() && $request->isSecure()) {
            $this->setIfMissing($response, 'Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($this->isPublicPage($request, $response)) {
            $this->setIfMissing($response, 'Content-Security-Policy-Report-Only', implode('; ', $this->contentPolicy));
        }

        return $response;
    }

    /**
     * The admin panel loads its own vendor scripts and is left out of the content policy, as is
     * a page served while the Vite dev server is running.
     */
    protected function isPublicPage(Request $request, Response $response): bool
    {
        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html') || Vite::isRunningHot()) {
            return false;
        }

        $adminPrefix = trim((string) config('core.admin-prefix'), '/');

        return $adminPrefix === '' || ! $request->is($adminPrefix, $adminPrefix.'/*');
    }

    protected function setIfMissing(Response $response, string $name, string $value): void
    {
        if (! $response->headers->has($name)) {
            $response->headers->set($name, $value);
        }
    }
}
