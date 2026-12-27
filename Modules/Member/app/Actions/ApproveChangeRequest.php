<?php

namespace Modules\Member\Actions;

use DomainException;
use Illuminate\Support\Facades\DB;
use Modules\Customer\Repositories\CustomerRepository;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Services\MemberActivity;
use Modules\Member\Services\MemberNotifier;
use Modules\Member\Services\MemberPhotos;
use Modules\Member\Services\ProfileSnapshot;

/**
 * Publish a pending request. Approving a registration also lets the member log in.
 */
class ApproveChangeRequest
{
    public function __construct(
        private MemberPhotos $photos,
        private MemberNotifier $notifier,
        private MemberActivity $activity,
        private CustomerRepository $customers,
    ) {}

    /**
     * @throws DomainException `not_pending`, `member_deleted` or `email_unverified`
     */
    public function __invoke(MemberChangeRequest $request, int $adminId, bool $verifiedOverride = false): void
    {
        $obsolete = [];

        [$request, $profile] = DB::transaction(function () use ($request, $adminId, $verifiedOverride, &$obsolete) {
            $request = MemberChangeRequest::query()->lockForUpdate()->findOrFail($request->id);
            if (! $request->isPending()) {
                throw new DomainException('not_pending');
            }

            $profile = MemberProfile::query()->lockForUpdate()->findOrFail($request->member_profile_id);
            $customer = $profile->customer;
            if (! $customer) {
                throw new DomainException('member_deleted');
            }

            $unverified = $customer->email_verified_at === null && $this->verificationIsOn();
            if ($request->isRegistration() && $unverified && ! $verifiedOverride) {
                throw new DomainException('email_unverified');
            }
            $overridden = $request->isRegistration() && $unverified;

            $payload = $request->payload ?? [];
            $customer->forceFill($payload['customer'] ?? []);
            $this->applyProfile($profile, $payload['profile'] ?? [], $obsolete);
            $this->applyFamily($profile, $payload['family'] ?? [], $obsolete);

            if (! $profile->approved_at) {
                $profile->approved_at = now();
                $profile->approved_by = $adminId;
                $customer->forceFill(['status' => config('core.enabled'), 'is_new' => config('customer.is_new.no')]);
                if ($overridden) {
                    $customer->email_verified_at = now();
                }
            }
            $profile->approval_status = config('member.approval_status.approved');

            $customer->save();
            $profile->save();

            $request->update([
                'status' => config('member.change_request.status.approved'),
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
                'verified_override' => $overridden ? config('core.yes') : config('core.no'),
            ]);

            $this->activity->log($adminId, 'approved', 'Approved '.($request->isRegistration() ? 'registration' : 'update').' request #'.$request->id
                .' of member #'.$customer->id.($overridden ? ' (email unverified, confirmed by phone)' : '')
                .': '.implode(', ', $request->changed_fields ?? []));

            return [$request, $profile->setRelation('customer', $customer)];
        });

        $this->photos->delete(...$obsolete);
        $this->photos->deleteFolder($request->pendingFolder());
        $this->customers->flushCache(config('customer.cache.name'));

        if ($request->isRegistration()) {
            $this->notifier->accountApproved($profile);
        } else {
            $this->notifier->changesApproved($profile);
        }
    }

    private function verificationIsOn(): bool
    {
        return (int) settings('customer', 'email_verification', config('customer.email_verification.yes')) !== (int) config('customer.email_verification.no');
    }

    /**
     * @param  array<string, mixed>  $changes
     * @param  list<string|null>  $obsolete
     */
    private function applyProfile(MemberProfile $profile, array $changes, array &$obsolete): void
    {
        $photo = $changes['photo'] ?? null;
        unset($changes['photo']);
        $profile->fill($changes);

        if ($photo !== null) {
            array_push($obsolete, $profile->photo, $profile->photo_thumb);
            $profile->fill(is_array($photo) ? $this->photos->promote($photo) : ['photo' => null, 'photo_thumb' => null]);
        }
    }

    /**
     * Only the entries the member changed are touched, so a family member an admin added or
     * edited in the meantime is left alone.
     *
     * @param  list<array<string, mixed>>  $entries
     * @param  list<string|null>  $obsolete
     */
    private function applyFamily(MemberProfile $profile, array $entries, array &$obsolete): void
    {
        $order = (int) $profile->family()->max('sort_order');

        foreach ($entries as $entry) {
            $member = $entry['id'] ? $profile->family()->find($entry['id']) : null;

            if ($entry['_action'] === 'delete') {
                if ($member) {
                    array_push($obsolete, $member->photo, $member->photo_thumb);
                    $member->delete();
                }

                continue;
            }

            $data = [
                'name' => $entry['name'],
                'relationship' => $entry['relationship'],
                'date_of_birth' => $entry['date_of_birth'] ?? null,
            ] + array_intersect_key($entry, array_flip(ProfileSnapshot::FAMILY_OPTIONAL_FIELDS));

            $photo = $entry['photo'] ?? null;
            if ($photo !== null) {
                array_push($obsolete, $member?->photo, $member?->photo_thumb);
                $data += is_array($photo) ? $this->photos->promote($photo) : ['photo' => null, 'photo_thumb' => null];
            }

            if ($member) {
                $member->update($data);
            } else {
                $profile->family()->create($data + ['sort_order' => ++$order]);
            }
        }
    }
}
