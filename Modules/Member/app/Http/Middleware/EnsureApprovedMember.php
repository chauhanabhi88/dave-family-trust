<?php

namespace Modules\Member\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Customer\Contracts\LoginGate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a member who may no longer log in (deactivated, deleted or never approved), and
 * keeps their own pages out of any cache.
 */
class EnsureApprovedMember
{
    public function __construct(private LoginGate $gate) {}

    public function handle(Request $request, Closure $next): Response
    {
        $member = Auth::guard('customer')->user();

        if ($member) {
            $result = $this->gate->check($member);
            if (! $result->allowed) {
                Auth::guard('customer')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('customer.login', updateUrlParams())->with('error', $result->message);
            }
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
