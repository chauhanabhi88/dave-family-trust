<?php

namespace Modules\Donation\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;
use Modules\Donation\Models\DonationReceiptSequence;
use Modules\Donation\Support\DonationSettings;

/**
 * Gap-free receipt numbers per financial year. It must run inside the transaction that stores
 * the number: a rollback then gives the number back.
 */
class ReceiptNumberAllocator
{
    public function next(CarbonInterface $paymentDate): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('A receipt number can only be allocated inside a transaction.');
        }

        $year = FinancialYear::for($paymentDate);
        DonationReceiptSequence::query()->insertOrIgnore([
            'financial_year' => $year, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $sequence = DonationReceiptSequence::query()->lockForUpdate()->findOrFail($year);
        $sequence->last_number++;
        $sequence->save();

        $prefix = substr(preg_replace('/[^A-Za-z0-9\-_]/', '', DonationSettings::string('receipt_prefix')) ?: 'TRUST', 0, 20);

        return sprintf('%s/%s/%05d', $prefix, $year, $sequence->last_number);
    }
}
