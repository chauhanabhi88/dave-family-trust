<?php

namespace Modules\Member\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;

/**
 * Members (and, in Excel, their families). The column keys are also the import format.
 */
class MembersExport implements WithMultipleSheets
{
    public const PROFILE_COLUMNS = [
        'id', 'first_name', 'middle_name', 'last_name', 'email', 'username', 'mobile', 'gender', 'age', 'date_of_birth',
        'education', 'occupation', 'designation', 'employer_name', 'business_address',
        'business_phone', 'about_me', 'family_number', 'gotra', 'marital_status', 'home_address',
        'alternate_mobile', 'approval_status', 'account_status', 'email_verified', 'registered_at',
    ];

    public const FAMILY_COLUMNS = ['member_id', 'member_name', 'name', 'relationship', 'age', 'date_of_birth', 'marital_status',
        'education', 'occupation'];

    /**
     * @param  Collection<int, MemberProfile>  $profiles  with customer and family loaded
     */
    public function __construct(private Collection $profiles, private bool $csv = false) {}

    public function sheets(): array
    {
        $members = new MemberSheet('members', self::PROFILE_COLUMNS, $this->profileRows(), $this->csv);

        // A CSV file holds one table: the members.
        return $this->csv ? [$members] : [$members, new MemberSheet('family', self::FAMILY_COLUMNS, $this->familyRows())];
    }

    /**
     * @return list<list<mixed>>
     */
    private function profileRows(): array
    {
        $date = fn ($value) => $value?->format('d-m-Y');

        return $this->profiles->map(function (MemberProfile $profile) use ($date) {
            $customer = $profile->customer;
            $status = ! $profile->approved_at ? 'awaiting'
                : ((int) $customer->status === (int) config('core.enabled') ? 'active' : 'inactive');

            return [
                $profile->id,
                $customer->first_name,
                $customer->middle_name,
                $customer->last_name,
                $customer->email,
                $customer->username,
                $customer->contact_number,
                $profile->gender ? trans('member::member.genders.'.config('member.genders.'.$profile->gender)) : '',
                $profile->age,
                $date($profile->date_of_birth),
                $profile->education,
                $profile->occupation,
                $profile->designation,
                $profile->employer_name,
                $profile->business_address,
                $profile->business_phone,
                $profile->about_me,
                $profile->family_number,
                $profile->gotra,
                MemberFamily::maritalStatusLabelFor($profile->marital_status),
                $profile->home_address,
                $profile->alternate_mobile,
                trans('member::member.approval.'.$profile->approval_status),
                trans('member::member.account.'.$status),
                trans('core::core.options.yesno.'.($customer->email_verified_at ? 'yes' : 'no')),
                $date($customer->created_at),
            ];
        })->values()->all();
    }

    /**
     * @return list<list<mixed>>
     */
    private function familyRows(): array
    {
        return $this->profiles->flatMap(fn (MemberProfile $profile) => $profile->family->map(fn ($relative) => [
            $profile->id,
            $profile->customer->full_name,
            $relative->name,
            $relative->relationship_label,
            $relative->age,
            $relative->date_of_birth?->format('d-m-Y'),
            MemberFamily::maritalStatusLabelFor($relative->marital_status),
            $relative->education,
            $relative->occupation,
        ]))->values()->all();
    }
}
