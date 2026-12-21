<?php

namespace Modules\Donation\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Donation\Models\Donation;
use Modules\Donation\Services\DonationActivity;
use Modules\Donation\Services\DonationNotifier;
use Modules\User\Models\User;

/**
 * A rejected donation and its screenshot are kept.
 */
class RejectDonation
{
    public function __construct(private DonationActivity $activity, private DonationNotifier $notifier) {}

    public function __invoke(Donation $donation, string $reason, User $by): bool
    {
        $row = DB::transaction(function () use ($donation, $reason, $by) {
            $row = Donation::query()->lockForUpdate()->findOrFail($donation->id);
            if (! $row->isPending()) {
                return null;
            }

            $row->update([
                'status' => config('donation.status.rejected'),
                'rejected_at' => now(),
                'rejected_by' => $by->id,
                'rejection_reason' => $reason,
            ]);
            $this->activity->log($by->id, $row, 'Rejected: '.$reason);

            return $row;
        });

        if ($row) {
            $this->notifier->rejected($row);
        }

        return $row !== null;
    }
}
