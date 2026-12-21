<?php

namespace Modules\Member\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Services\MemberRegistrar;

/**
 * Gives every existing account a profile so nobody who could log in yesterday is locked out.
 * Accounts that never finished signing up (disabled and unverified) go to the approval queue
 * instead. Safe to run again: accounts that already have a profile are skipped.
 */
class BackfillMemberProfilesSeeder extends Seeder
{
    public function run(MemberRegistrar $registrar): void
    {
        Customer::withTrashed()
            ->whereNotIn('id', MemberProfile::query()->select('customer_id'))
            ->chunkById(200, function ($customers) use ($registrar) {
                foreach ($customers as $customer) {
                    $unfinished = (int) $customer->status !== (int) config('core.enabled') && $customer->email_verified_at === null;

                    if ($unfinished) {
                        $registrar->pending($customer);

                        continue;
                    }

                    $profile = $registrar->approved($customer);
                    $profile->forceFill(['approved_at' => $customer->created_at ?? now()])->save();
                }
            });
    }
}
