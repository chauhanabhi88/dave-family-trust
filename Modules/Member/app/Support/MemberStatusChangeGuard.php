<?php

namespace Modules\Member\Support;

use Modules\Customer\Contracts\StatusChangeGuard;
use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberProfile;

/**
 * Stops the older member screens from enabling a registration that was never approved.
 */
class MemberStatusChangeGuard implements StatusChangeGuard
{
    public function canEnable(Customer $customer): bool
    {
        $profile = MemberProfile::where('customer_id', $customer->id)->first();

        return ! $profile || $profile->approved_at !== null;
    }
}
