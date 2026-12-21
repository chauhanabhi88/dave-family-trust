<?php

namespace Modules\Donation\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Read access to the `donation` settings that never throws and always falls back to the module
 * default, so the public page renders even before the settings row exists.
 */
class DonationSettings
{
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $value = settings('donation', $key);
        } catch (Throwable) {
            $value = null;
        }

        if ($value === null || (is_string($value) && trim($value) === '')) {
            return $default ?? config('donation.defaults.'.$key);
        }

        return $value;
    }

    public static function string(string $key): string
    {
        return trim((string) self::get($key));
    }

    public static function isYes(string $key): bool
    {
        return (int) self::get($key) === (int) config('core.yes');
    }

    public static function minAmount(): float
    {
        return max(1, (float) self::get('min_amount'));
    }

    public static function maxAmount(): float
    {
        return max(self::minAmount(), (float) self::get('max_amount'));
    }

    /**
     * @return list<int>
     */
    public static function suggestedAmounts(): array
    {
        $amounts = array_map('intval', explode(',', (string) self::get('suggested_amounts')));

        return array_values(array_filter($amounts, fn (int $amount) => $amount >= self::minAmount() && $amount <= self::maxAmount()));
    }

    /**
     * Public URL of an image setting, or null when it is not set or the file is gone.
     */
    public static function imageUrl(string $key): ?string
    {
        $path = self::string($key);

        return $path !== '' && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }
}
