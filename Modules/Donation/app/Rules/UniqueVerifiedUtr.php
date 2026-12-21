<?php

namespace Modules\Donation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Donation\Models\Donation;

/**
 * One bank transaction pays for one receipt.
 */
class UniqueVerifiedUtr implements ValidationRule
{
    public function __construct(private int $donationId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $other = self::holder((string) $value, $this->donationId);

        if ($other) {
            $fail(trans('donation::donation.messages.utr_used', ['reference' => $other->reference]));
        }
    }

    public static function holder(string $reference, int $exceptId, bool $lock = false): ?Donation
    {
        $normalized = Donation::normalizeReference($reference);
        if ($normalized === null) {
            return null;
        }

        return Donation::query()
            ->where('upi_reference_normalized', $normalized)
            ->whereKeyNot($exceptId)
            ->whereIn('status', [config('donation.status.verified'), config('donation.status.refunded')])
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
    }
}
