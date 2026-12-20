<?php

namespace Modules\Customer\Support;

use Modules\Customer\Contracts\LoginGate;
use Modules\Customer\Models\Customer;

/**
 * Default gate: a member may log in while their status is enabled.
 */
class StatusLoginGate implements LoginGate
{
    public function check(Customer $customer): LoginGateResult
    {
        if ((int) $customer->status === (int) config('core.enabled')) {
            return LoginGateResult::allowed();
        }

        $verificationOn = (int) settings('customer', 'email_verification', config('customer.email_verification.yes')) !== (int) config('customer.email_verification.no');

        if ($verificationOn && $customer->email_verified_at === null) {
            return LoginGateResult::denied(LoginGateResult::REASON_NOT_VERIFIED);
        }

        return LoginGateResult::denied(LoginGateResult::REASON_DEACTIVATED);
    }

    public function allows(Customer $customer): bool
    {
        return $this->check($customer)->allowed;
    }
}
