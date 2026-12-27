<?php

namespace Modules\Customer\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Handler\Log;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Customer\Contracts\RegistrationExtension;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Emails\CustomerRegistrationAdminMail;
use Modules\Customer\Http\Requests\RegisterRequest;
use Modules\Customer\Models\Customer;
use Modules\Customer\Repositories\CustomerRepository;

class RegisterController extends FrontendController
{
    protected $customer = null;

    protected $customerEntity = null;

    protected $log;

    public function __construct(CustomerRepository $customer, Customer $customerEntity, Log $log)
    {
        parent::__construct();
        $this->customer = $customer;
        $this->customerEntity = $customerEntity;
        $this->log = $log;
    }

    /**
     * Show the registration page.
     */
    public function index()
    {
        $bodyClassName = 'header-br';

        return view('customer::frontend.auth.register', compact('bodyClassName'));
    }

    /**
     * Verify a member's email address from the emailed link.
     *
     * Verification only stamps `email_verified_at`; what else happens (enabling the account, or
     * waiting for admin approval) is decided by the bound RegistrationExtension.
     */
    public function emailVerification(Request $request)
    {
        try {
            // The emailed token is URL-safe ('-_~' stand in for '+/='); links from before that change still work.
            $id = decrypt_It(strtr((string) $request->route('id'), '-_~', '+/='));
            $customer = $id ? $this->customer->find($id) : null;

            if (! $customer) {
                return $this->toLogin('warning', trans('customer::customer.messages.email_verification_fail'));
            }

            if (! empty($customer->email_verified_at)) {
                return $this->toLogin('success', trans('customer::customer.messages.email_verification_already_reg'));
            }

            $customer->forceFill(['email_verified_at' => now()])->save();
            app(RegistrationExtension::class)->onVerified($customer);

            $enabled = (int) $customer->fresh()->status === (int) config('core.enabled');

            return $this->toLogin('success', trans($enabled
                ? 'customer::customer.messages.email_verification_success'
                : 'customer::customer.messages.email_verified_pending_approval'));
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'RegisterController_emailVerification: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));

            return $this->toLogin('error', $e->getMessage());
        }
    }

    /**
     * Store a registration. The account is created with the status the RegistrationExtension asks for.
     */
    public function postRegister(RegisterRequest $request)
    {
        try {
            $extension = app(RegistrationExtension::class);
            $verificationOn = (int) settings('customer', 'email_verification', config('customer.email_verification.yes')) !== (int) config('customer.email_verification.no');

            if (Customer::onlyTrashed()->where('email', $request->input('email'))->exists()) {
                return redirect()->route('customer.signup', updateUrlParams(['type' => config('core.route_type')]))->with('error', trans('customer::customer.messages.soft_delete_email_msg'));
            }

            $status = $extension->initialStatus();
            // One transaction: an account must never be left without what the extension adds.
            $customer = DB::transaction(function () use ($request, $extension, $status) {
                $customer = $this->customer->create([
                    'first_name' => $request->input('first_name'),
                    'middle_name' => $request->input('middle_name'),
                    'last_name' => $request->input('last_name'),
                    'email' => $request->input('email'),
                    'contact_number' => $request->input('contact_number'),
                    'password' => Hash::make((string) $request->input('password')),
                    'status' => $status,
                    'is_new' => $status === (int) config('core.enabled') ? config('customer.is_new.no') : config('customer.is_new.yes'),
                ]);

                $extension->afterRegister($customer, $request->validated());

                return $customer;
            });

            $this->sendMail(fn () => $verificationOn ? Mail::send(new CustomerEmailVerifyMail($customer)) : null);
            $this->sendMail(fn () => Mail::send(new CustomerRegistrationAdminMail($customer)));

            return redirect()
                ->route('customer.login', updateUrlParams(['type' => config('core.route_type')]))
                ->with('success', trans('customer::customer.messages.registration_submitted'));
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'RegisterController_postRegister: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));

            return redirect()->route('customer.signup', updateUrlParams(['type' => config('core.route_type')]))->with('error', $e->getMessage());
        }
    }

    private function toLogin(string $type, string $message)
    {
        return redirect()->route('customer.login', updateUrlParams(['type' => config('core.route_type')]))->with($type, $message);
    }

    /**
     * A mail problem must not undo a registration that has already been saved.
     */
    private function sendMail(callable $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            $this->log->generateLog('error', 'RegisterController_sendMail: '.$e->getMessage(), ['error' => $e->getTraceAsString()], \config('customer.customer_general_front'));
        }
    }
}
