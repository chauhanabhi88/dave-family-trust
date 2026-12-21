<?php

namespace Modules\Member\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Customer\Contracts\LoginGate;
use Modules\Member\Services\MemberSettings;
use Symfony\Component\HttpFoundation\Response;

/**
 * The member directory is public unless the Trust has switched on "login required".
 */
class DirectoryAccess
{
    public function __construct(private MemberSettings $settings, private LoginGate $gate) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->settings->directoryRequiresLogin()) {
            return $next($request);
        }

        $member = auth('customer')->user();

        if (! $member || ! $this->gate->allows($member)) {
            return redirect()->guest(route('customer.login', updateUrlParams()))
                ->with('warning', trans('member::frontend.messages.directory_login'));
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
