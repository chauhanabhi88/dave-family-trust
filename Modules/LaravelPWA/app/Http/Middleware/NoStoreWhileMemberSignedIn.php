<?php

namespace Modules\LaravelPWA\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every page a signed-in member sees carries their name, so none of them may be stored by the
 * browser or the service worker.
 */
class NoStoreWhileMemberSignedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (Auth::guard('customer')->check()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
