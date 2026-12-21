<?php

namespace Modules\Member\Observers;

use Modules\Customer\Models\Customer;
use Modules\Member\Services\MemberRegistrar;

/**
 * Gives accounts created outside the website signup form a profile: approved when an admin
 * adds one, waiting for approval when it comes through the API signup.
 */
class CustomerObserver
{
    public function __construct(private MemberRegistrar $registrar) {}

    public function created(Customer $customer): void
    {
        $request = request();

        if ($request->is('api/*/customers/signup')) {
            $customer->forceFill(['status' => config('core.disabled'), 'is_new' => config('customer.is_new.yes')])->saveQuietly();
            $this->registrar->pending($customer);
        } elseif ($request->is(config('core.admin-prefix').'/*', 'api/*/customers/store')) {
            $this->registrar->approved($customer, adminId: $request->user()?->id);
        }
    }
}
