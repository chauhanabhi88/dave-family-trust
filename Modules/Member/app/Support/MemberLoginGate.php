<?php

namespace Modules\Member\Support;

use Modules\Customer\Contracts\LoginGate;
use Modules\Customer\Models\Customer;
use Modules\Customer\Support\LoginGateResult;
use Modules\Customer\Support\StatusLoginGate;
use Modules\Member\Models\MemberProfile;

/**
 * The admin-approval gate: a member can log in only once the registration has been approved.
 */
class MemberLoginGate implements LoginGate
{
    public function __construct(private StatusLoginGate $status) {}

    public function check(Customer $customer): LoginGateResult
    {
        $profile = MemberProfile::where('customer_id', $customer->id)->first();

        // Accounts made outside the member workflow keep the plain status rule.
        if (! $profile) {
            return $this->status->check($customer);
        }

        if (! $profile->approved_at) {
            return $this->denyUnapproved($customer, $profile);
        }

        return (int) $customer->status === (int) config('core.enabled')
            ? LoginGateResult::allowed()
            : LoginGateResult::denied(LoginGateResult::REASON_DEACTIVATED);
    }

    public function allows(Customer $customer): bool
    {
        return $this->check($customer)->allowed;
    }

    private function denyUnapproved(Customer $customer, MemberProfile $profile): LoginGateResult
    {
        $verificationOn = (int) settings('customer', 'email_verification', config('customer.email_verification.yes')) !== (int) config('customer.email_verification.no');

        if ($verificationOn && $customer->email_verified_at === null) {
            return LoginGateResult::denied(LoginGateResult::REASON_NOT_VERIFIED);
        }

        if ($profile->approval_status === config('member.approval_status.rejected')) {
            $reason = $profile->changeRequests()
                ->where('status', config('member.change_request.status.rejected'))
                ->latest('id')
                ->value('admin_note');

            return LoginGateResult::denied(
                LoginGateResult::REASON_REJECTED,
                $reason ? trans('member::frontend.messages.registration_rejected', ['reason' => $reason]) : null,
            );
        }

        return LoginGateResult::denied(LoginGateResult::REASON_AWAITING_APPROVAL);
    }
}
