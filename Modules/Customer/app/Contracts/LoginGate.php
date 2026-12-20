<?php

namespace Modules\Customer\Contracts;

use Modules\Customer\Models\Customer;
use Modules\Customer\Support\LoginGateResult;

/**
 * Decides whether a member may log in. The Member module replaces the default binding
 * to add the admin-approval gate.
 */
interface LoginGate
{
    public function check(Customer $customer): LoginGateResult;

    public function allows(Customer $customer): bool;
}
