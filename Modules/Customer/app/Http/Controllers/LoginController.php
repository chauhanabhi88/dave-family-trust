<?php

namespace Modules\Customer\Http\Controllers;

use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Core\Handler\Log;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Customer\Contracts\LoginGate;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Http\Requests\LoginRequest;
use Modules\Customer\Models\Customer;
use Modules\Customer\Repositories\CustomerLoginLogRepository;
use Modules\Customer\Support\LoginGateResult;
use Modules\Customer\Support\LoginIdentifier;

class LoginController extends FrontendController
{
    protected $redirectTo = '';

    protected $maxAttempts = 5;

    protected $decayMinutes = 5;

    private $log;

    public function __construct(Log $log)
    {
        $this->log = $log;
        $this->redirectTo = route(config('customer.redirect_route_after_login'), updateUrlParams(['type' => config('core.route_type')]));
    }

    public function index()
    {
        $bodyClassName = 'header-br';

        return view('customer::frontend.auth.login', compact('bodyClassName'));
    }

    public function postLogin(LoginRequest $request)
    {
        try {
            $identifier = (string) $request->input($this->username());
            $customer = Customer::whereLogin($identifier)->first();
            $throttleKey = $this->throttleKey($request, $customer);

            if (RateLimiter::tooManyAttempts($throttleKey, $this->maxAttempts)) {
                return $this->backToLogin(trans('customer::customer.messages.too_many_attempts', [
                    'minutes' => max(1, (int) ceil(RateLimiter::availableIn($throttleKey) / 60)),
                ]));
            }

            /* a soft-deleted member keeps the address reserved */
            if (! $customer && Customer::onlyTrashed()->whereLogin($identifier)->exists()) {
                return $this->backToLogin(trans('customer::customer.messages.soft_delete_email_msg'));
            }

            /* unknown account and wrong password give the same message, so nothing is disclosed */
            if (! $customer || ! Hash::check((string) $request->password, (string) $customer->password)) {
                RateLimiter::hit($throttleKey, $this->decayMinutes * 60);

                return $this->backToLogin(trans('customer::customer.messages.wrong_credentials'));
            }

            $result = app(LoginGate::class)->check($customer);
            if (! $result->allowed) {
                if ($result->reason === LoginGateResult::REASON_NOT_VERIFIED) {
                    $this->resendVerificationMail($customer);
                }

                return $this->backToLogin($result->message)->with('login_reason', $result->reason);
            }

            RateLimiter::clear($throttleKey);
            Auth::guard('customer')->login($customer, $request->boolean('remember'));
            $request->session()->regenerate();

            app(CustomerLoginLogRepository::class)->create([
                'ip_address' => $request->ip(),
                'action' => config('customer.customerLoginLogArr.login.action'),
                'customer_id' => $customer->id,
                'device' => 'web',
            ]);

            return $this->authenticated($request, $customer)
                ?: redirect()->intended(route(config('customer.redirect_route_after_login'), updateUrlParams(['type' => config('core.route_type')])));
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'LoginController_postLogin: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));

            return $this->backToLogin($e->getMessage());
        }
    }

    /**
     * The Customer has been authenticated.
     *
     * @param  mixed  $customer
     * @return mixed
     */
    protected function authenticated(LoginRequest $request, $customer)
    {
        //
    }

    /**
     * Log out. The route is POST only; the unnamed GET sibling is logoutRedirect().
     */
    public function logout(Request $request)
    {
        $customerId = Auth::guard('customer')->id();
        Auth::guard('customer')->logout();

        if ($customerId) {
            app(CustomerLoginLogRepository::class)->create([
                'ip_address' => $request->ip(),
                'action' => config('customer.customerLoginLogArr.logout.action'),
                'customer_id' => $customerId,
                'device' => 'web',
            ]);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route(config('customer.redirect_route_not_logged_in'), updateUrlParams(['type' => config('core.route_type')]))
            ->with('pwa_clear', 1);
    }

    /**
     * An old GET link to /customer/logout only goes to My Account; it never logs anyone out.
     */
    public function logoutRedirect(): RedirectResponse
    {
        return redirect()->route('customer.myaccount', updateUrlParams(['type' => config('core.route_type')]));
    }

    /**
     * Get the login username to be used by the controller.
     *
     * @return string
     */
    public function username()
    {
        return config('customer.login_column');
    }

    /**
     * Get the guard to be used during authentication.
     *
     * @return StatefulGuard
     */
    protected function guard()
    {
        return Auth::guard('customer');
    }

    private function backToLogin(string $message): RedirectResponse
    {
        return redirect()
            ->route('customer.login', updateUrlParams(['type' => config('core.route_type')]))
            ->withInput(request()->only($this->username()))
            ->with('error', $message);
    }

    /** Counted per account, so switching between email and username does not buy more tries. */
    private function throttleKey(Request $request, ?Customer $customer): string
    {
        $account = $customer->email ?? LoginIdentifier::normalize((string) $request->input($this->username()));

        return 'customer-login|'.strtolower($account).'|'.$request->ip();
    }

    private function resendVerificationMail(Customer $customer): void
    {
        try {
            Mail::send(new CustomerEmailVerifyMail($customer));
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'LoginController_resendVerification: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));
        }
    }
}
