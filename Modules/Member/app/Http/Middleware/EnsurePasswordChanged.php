<?php

namespace Modules\Member\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Member\Services\MemberSettings;
use Symfony\Component\HttpFoundation\Response;

/**
 * When the "force password change" setting is on, a member who was given a password by the Trust
 * (flagged must_change_password) is held at the change-password page until they set a new one.
 */
class EnsurePasswordChanged
{
    public function __construct(private MemberSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $member = Auth::guard('customer')->user();

        if ($member && $member->mustChangePassword() && $this->settings->forcePasswordChange()) {
            return redirect()->route('customer.change-password', updateUrlParams())
                ->with('error', trans('member::frontend.messages.must_change_password'));
        }

        return $next($request);
    }
}
