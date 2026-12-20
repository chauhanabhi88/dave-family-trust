<?php

namespace Modules\Customer\Contracts;

use Modules\Customer\Models\Customer;

/**
 * Guards the legacy admin screens against enabling a member whose registration
 * has not been approved yet.
 */
interface StatusChangeGuard
{
    public function canEnable(Customer $customer): bool;
}
