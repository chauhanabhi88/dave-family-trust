<?php

namespace Modules\Member\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Support\ProfileRules;

/**
 * Changes made by the Trust itself. They take effect at once: no approval step.
 */
class AdminMemberService
{
    public function __construct(
        private MemberRegistrar $registrar,
        private MemberPhotos $photos,
        private ChangeRequestService $changes,
        private MemberActivity $activity,
    ) {}

    /**
     * @param  array<string, mixed>  $member  validated `member` fields
     * @param  list<array<string, mixed>>  $family
     * @param  array<int, UploadedFile>  $familyPhotos  keyed like `$family`
     */
    public function create(array $member, array $family, ?UploadedFile $photo, array $familyPhotos, int $adminId): MemberProfile
    {
        return DB::transaction(function () use ($member, $family, $photo, $familyPhotos, $adminId) {
            $customer = Customer::create([
                'first_name' => strip_tags($member['first_name']),
                'middle_name' => $this->middleName($member),
                'last_name' => strip_tags($member['last_name']),
                'email' => $member['email'],
                'contact_number' => $member['contact_number'],
                'password' => Hash::make(($member['password'] ?? null) ?: (config('member.default_password') ?: Str::random(40))),
                'status' => (int) ($member['status'] ?? config('core.enabled')),
                'is_new' => config('customer.is_new.no'),
            ]);
            // The member did not choose this password (admin typed it or a set-password link is
            // sent), so require a change at next login.
            $customer->forceFill(['email_verified_at' => now(), 'must_change_password' => config('core.yes')])->save();

            $profile = $this->registrar->approved($customer, [], $adminId);
            $this->saveProfile($profile, $member, $photo);
            $this->saveFamily($profile, $family, $familyPhotos);
            $this->activity->log($adminId, 'edited', 'Added member #'.$customer->id);

            return $profile;
        });
    }

    /**
     * @param  array<string, mixed>  $member
     * @param  list<array<string, mixed>>  $family
     * @param  array<int, UploadedFile>  $familyPhotos
     */
    public function update(MemberProfile $profile, array $member, array $family, ?UploadedFile $photo, array $familyPhotos, bool $supersede, int $adminId): void
    {
        DB::transaction(function () use ($profile, $member, $family, $photo, $familyPhotos, $supersede, $adminId) {
            $customer = $profile->customer;
            $customer->forceFill([
                'first_name' => strip_tags($member['first_name']),
                'last_name' => strip_tags($member['last_name']),
                'contact_number' => $member['contact_number'],
            ]);
            if (array_key_exists('middle_name', $member)) {
                $customer->middle_name = $this->middleName($member);
            }
            if (! empty($member['password'])) {
                $customer->password = Hash::make($member['password']);
            }
            // The status of a member who was never approved belongs to the approval queue.
            if ($profile->approved_at && isset($member['status'])) {
                $customer->status = (int) $member['status'];
            }
            $customer->save();

            $this->saveProfile($profile, $member, $photo);
            $this->saveFamily($profile, $family, $familyPhotos);

            if ($supersede) {
                $this->changes->supersede($profile);
            }
            $this->activity->log($adminId, 'edited', 'Edited member #'.$customer->id.($supersede ? ' and discarded pending changes' : ''));
        });
    }

    /**
     * @param  array<string, mixed>  $member
     */
    private function middleName(array $member): ?string
    {
        return strip_tags((string) ($member['middle_name'] ?? '')) ?: null;
    }

    /**
     * @param  array<string, mixed>  $member
     */
    private function saveProfile(MemberProfile $profile, array $member, ?UploadedFile $photo): void
    {
        $values = ProfileRules::values($member, config('core.encrypt.php_datepicker_format'));
        unset($values['first_name'], $values['middle_name'], $values['last_name'], $values['contact_number']);
        $profile->fill($values);
        if (array_key_exists('family_number', $member)) {
            $profile->family_number = $member['family_number'];
        }

        $old = [$profile->photo, $profile->photo_thumb];
        if ($photo) {
            $stored = $this->photos->store($photo, 'member/photos');
            $profile->fill(['photo' => $stored['path'], 'photo_thumb' => $stored['thumb']]);
        } elseif (! empty($member['remove_photo'])) {
            $profile->fill(['photo' => null, 'photo_thumb' => null]);
        }
        $replaced = $profile->isDirty('photo');
        $profile->save();

        if ($replaced) {
            $this->photos->delete(...$old);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<int, UploadedFile>  $files
     */
    private function saveFamily(MemberProfile $profile, array $rows, array $files): void
    {
        $order = 0;
        foreach ($rows as $index => $row) {
            $member = ! empty($row['id']) ? $profile->family()->find($row['id']) : null;

            if (! empty($row['_delete'])) {
                if ($member) {
                    $this->photos->delete($member->photo, $member->photo_thumb);
                    $member->delete();
                }

                continue;
            }
            if (empty($row['name'])) {
                continue;
            }

            $data = [
                'name' => strip_tags($row['name']),
                'relationship' => $row['relationship'],
                'date_of_birth' => ProfileRules::values(
                    ['date_of_birth' => $row['date_of_birth'] ?? null],
                    config('core.encrypt.php_datepicker_format'),
                )['date_of_birth'],
                'sort_order' => ++$order,
            ];
            foreach (ProfileSnapshot::FAMILY_OPTIONAL_FIELDS as $field) {
                if (array_key_exists($field, $row)) {
                    $data[$field] = is_string($row[$field]) ? strip_tags($row[$field]) : $row[$field];
                }
            }

            $old = [$member?->photo, $member?->photo_thumb];
            if (isset($files[$index])) {
                $stored = $this->photos->store($files[$index], 'member/photos', family: true);
                $data += ['photo' => $stored['path'], 'photo_thumb' => $stored['thumb']];
            } elseif (! empty($row['remove_photo'])) {
                $data += ['photo' => null, 'photo_thumb' => null];
            }

            if ($member) {
                $member->update($data);
                if (array_key_exists('photo', $data)) {
                    $this->photos->delete(...$old);
                }
            } else {
                $profile->family()->create($data);
            }
        }
    }
}
