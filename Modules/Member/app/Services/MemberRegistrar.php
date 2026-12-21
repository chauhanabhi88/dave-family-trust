<?php

namespace Modules\Member\Services;

use Illuminate\Http\UploadedFile;
use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberProfile;

/**
 * Creates the profile that goes with a new member account.
 */
class MemberRegistrar
{
    public function __construct(private ChangeRequestService $changes) {}

    /**
     * A self-registered member: nothing is public and login is refused until approval.
     *
     * @param  array<string, mixed>  $values  profile fields to review
     */
    public function pending(Customer $customer, array $values = [], ?UploadedFile $photo = null): MemberProfile
    {
        $profile = $this->create($customer, ['approval_status' => config('member.approval_status.pending')]);
        $this->changes->stageProfile($profile, $values, $photo);

        return $profile;
    }

    /**
     * A member added by the Trust: already approved.
     *
     * @param  array<string, mixed>  $values
     */
    public function approved(Customer $customer, array $values = [], ?int $adminId = null): MemberProfile
    {
        return $this->create($customer, $values + [
            'approval_status' => config('member.approval_status.approved'),
            'approved_at' => now(),
            'approved_by' => $adminId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function create(Customer $customer, array $values): MemberProfile
    {
        $profile = MemberProfile::firstOrNew(['customer_id' => $customer->id]);
        $profile->slug ??= MemberProfile::makeSlug($customer->first_name.' '.$customer->last_name);
        $profile->fill(array_filter($values, fn ($value) => $value !== null))->save();

        return $profile->setRelation('customer', $customer);
    }
}
