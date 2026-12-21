<?php

namespace Modules\Donation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A logged-in member's donation form is filled with their details, so it is never kept by a
 * browser or the app's worker.
 */
class NoStoreForMembers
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
