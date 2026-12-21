<?php

namespace Modules\Member\Actions;

use DomainException;
use Illuminate\Support\Facades\DB;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberProfile;
use Modules\Member\Services\MemberActivity;
use Modules\Member\Services\MemberNotifier;
use Modules\Member\Services\MemberPhotos;

/**
 * Turn a pending request down, with a reason the member is told. Live data is not touched.
 */
class RejectChangeRequest
{
    public function __construct(
        private MemberPhotos $photos,
        private MemberNotifier $notifier,
        private MemberActivity $activity,
    ) {}

    /**
     * @throws DomainException `not_pending`
     */
    public function __invoke(MemberChangeRequest $request, int $adminId, string $reason): void
    {
        [$request, $profile] = DB::transaction(function () use ($request, $adminId, $reason) {
            $request = MemberChangeRequest::query()->lockForUpdate()->findOrFail($request->id);
            if (! $request->isPending()) {
                throw new DomainException('not_pending');
            }

            $profile = MemberProfile::query()->lockForUpdate()->findOrFail($request->member_profile_id);

            $request->update([
                'status' => config('member.change_request.status.rejected'),
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
                'admin_note' => $reason,
            ]);

            if ($request->isRegistration() && ! $profile->approved_at) {
                $profile->update(['approval_status' => config('member.approval_status.rejected')]);
            }

            $this->activity->log($adminId, 'rejected', 'Rejected change request #'.$request->id.' of member #'.$profile->customer_id);

            return [$request, $profile];
        });

        $this->photos->deleteFolder($request->pendingFolder());

        if (! $profile->customer) {
            return;
        }

        if ($request->isRegistration()) {
            $this->notifier->accountRejected($profile, $reason);
        } else {
            $this->notifier->changesRejected($profile, $reason);
        }
    }
}
