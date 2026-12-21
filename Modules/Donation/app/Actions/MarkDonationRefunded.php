<?php

namespace Modules\Donation\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Donation\Models\Donation;
use Modules\Donation\Models\DonorStory;
use Modules\Donation\Services\DonationActivity;
use Modules\User\Models\User;

/**
 * Records that the Trust returned the money. The receipt number stays used.
 */
class MarkDonationRefunded
{
    public function __construct(private DonationActivity $activity) {}

    public function __invoke(Donation $donation, string $note, User $by): bool
    {
        $done = DB::transaction(function () use ($donation, $note, $by) {
            $row = Donation::query()->lockForUpdate()->findOrFail($donation->id);
            if (! $row->isVerified()) {
                return false;
            }

            $row->update([
                'status' => config('donation.status.refunded'),
                'refunded_at' => now(),
                'refunded_by' => $by->id,
                'refund_note' => $note,
            ]);

            DonorStory::where('donation_id', $row->id)->first()?->update(['status' => config('core.disabled')]);
            $this->activity->log($by->id, $row, 'Marked refunded: '.$note);

            return true;
        });

        if ($done) {
            Cache::forget('donation.wall');
            Cache::forget('dashboard.donations');
        }

        return $done;
    }
}
