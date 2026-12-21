<?php

namespace Modules\Donation\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Donation\Jobs\GenerateAndSendReceipt;
use Modules\Donation\Models\Donation;
use Modules\Donation\Rules\UniqueVerifiedUtr;
use Modules\Donation\Services\DonationActivity;
use Modules\Donation\Services\ReceiptNumberAllocator;
use Modules\User\Models\User;

/**
 * The only way a receipt is issued. Safe to repeat: the row is locked and a donation that is
 * no longer pending is left alone.
 */
class VerifyDonation
{
    public function __construct(
        private ReceiptNumberAllocator $receipts,
        private CreateStoryFromDonation $createStory,
        private DonationActivity $activity,
    ) {}

    /**
     * @param  array<string, mixed>|null  $story  fields of the "Publish donor story" panel, when ticked
     * @return bool false when the donation was not pending (already verified or rejected)
     *
     * @throws ValidationException when the transaction ID is on another verified donation
     */
    public function __invoke(Donation $donation, User $by, string $transactionId, ?array $story = null): bool
    {
        $verified = DB::transaction(function () use ($donation, $by, $transactionId, $story) {
            $row = Donation::query()->lockForUpdate()->findOrFail($donation->id);
            if (! $row->isPending()) {
                return false;
            }

            // Taking the number first makes verifications queue up, so the check below is safe.
            // A refusal rolls the number back.
            $receiptNo = $this->receipts->next($row->payment_date);

            if ($other = UniqueVerifiedUtr::holder($transactionId, $row->id, lock: true)) {
                throw ValidationException::withMessages([
                    'upi_reference' => trans('donation::donation.messages.utr_used', ['reference' => $other->reference]),
                ]);
            }

            $row->fill([
                'status' => config('donation.status.verified'),
                'verified_at' => now(),
                'verified_by' => $by->id,
                'upi_reference' => trim($transactionId),
                'upi_reference_normalized' => Donation::normalizeReference($transactionId),
                'receipt_no' => $receiptNo,
            ])->save();

            $this->activity->log($by->id, $row, 'Verified, receipt '.$receiptNo);

            if ($story !== null && $row->canHaveStory()) {
                ($this->createStory)($row, $story, $by);
            }

            return true;
        }, 3);

        if ($verified) {
            Cache::forget('donation.wall');
            Cache::forget('dashboard.donations');
            GenerateAndSendReceipt::dispatch($donation->id);
        }

        return $verified;
    }
}
