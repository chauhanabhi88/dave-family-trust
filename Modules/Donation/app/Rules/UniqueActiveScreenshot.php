<?php

namespace Modules\Donation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Modules\Donation\Models\Donation;

/**
 * The same screenshot file cannot be used twice while its donation is pending or verified.
 */
class UniqueActiveScreenshot implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $used = Donation::query()
            ->where('screenshot_hash', hash_file('sha256', $value->getRealPath()))
            ->whereIn('status', [config('donation.status.pending'), config('donation.status.verified')])
            ->exists();

        if ($used) {
            $fail(trans('donation::frontend.validation.screenshot_used'));
        }
    }
}
