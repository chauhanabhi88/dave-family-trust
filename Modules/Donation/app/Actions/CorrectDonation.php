<?php

namespace Modules\Donation\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Donation\Models\Donation;
use Modules\Donation\Services\DonationActivity;
use Modules\User\Models\User;

/**
 * Fix a typing mistake in the amount or the payment date before verification.
 */
class CorrectDonation
{
    public function __construct(private DonationActivity $activity) {}

    /**
     * Returns false when the donation is no longer pending, so nothing was changed.
     */
    public function __invoke(Donation $donation, float $amount, Carbon $paymentDate, string $reason, User $by): bool
    {
        return DB::transaction(function () use ($donation, $amount, $paymentDate, $reason, $by) {
            $row = Donation::query()->lockForUpdate()->findOrFail($donation->id);
            if (! $row->isPending()) {
                return false;
            }

            $changes = [];
            if (round((float) $row->amount, 2) !== round($amount, 2)) {
                $changes[] = 'amount '.$row->amount.' → '.number_format($amount, 2, '.', '');
                // Keeps the very first value when corrected twice.
                $row->amount_corrected_from ??= $row->amount;
                $row->amount = $amount;
            }
            if (! $row->payment_date->isSameDay($paymentDate)) {
                $changes[] = 'payment date '.$row->payment_date->format('d-m-Y').' → '.$paymentDate->format('d-m-Y');
                $row->payment_date = $paymentDate->toDateString();
            }
            if ($changes === []) {
                return true;
            }

            $note = 'Corrected '.implode(', ', $changes).'. Reason: '.$reason;
            $row->admin_note = trim($row->admin_note."\n".'['.now()->format('d-m-Y H:i').'] '.$by->name.': '.$note);
            $row->save();

            $this->activity->log($by->id, $row, $note);

            return true;
        });
    }
}
