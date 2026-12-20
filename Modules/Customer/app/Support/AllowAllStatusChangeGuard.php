<?php

namespace Modules\Customer\Support;

use Modules\Customer\Contracts\StatusChangeGuard;
use Modules\Customer\Models\Customer;

class AllowAllStatusChangeGuard implements StatusChangeGuard
{
    public function canEnable(Customer $customer): bool
    {
        return true;
    }
}
