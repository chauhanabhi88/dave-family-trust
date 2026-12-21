<?php

namespace Modules\Member\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Modules\Core\Http\Controllers\FrontendController;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Models\Customer;

class VerificationController extends FrontendController
{
    /**
     * Send the verification link again. The answer is the same whether or not the address is
     * registered, so the form never reveals who is.
     */
    public function resend(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:191']]);

        $customer = Customer::where('email', $validated['email'])->whereNull('email_verified_at')->first();

        if ($customer) {
            try {
                Mail::send(new CustomerEmailVerifyMail($customer));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('customer.login', updateUrlParams())
            ->with('success', trans('member::frontend.messages.verification_resent'));
    }
}
