<?php

namespace Modules\Customer\Support;

use Illuminate\Support\Facades\DB;

/**
 * What a member types to log in: an email address or a username. A username is the member's
 * 10-digit mobile number, or `member{id}` when there is no usable number.
 */
class LoginIdentifier
{
    /** The column to look the typed value up in. Usernames never contain "@". */
    public static function column(string $value): string
    {
        return str_contains($value, '@') ? 'email' : 'username';
    }

    /** The typed value as it is stored, so "+91 98765-43210" finds 9876543210. */
    public static function normalize(string $value): string
    {
        $value = trim($value);

        if (self::column($value) === 'email') {
            return $value;
        }

        return self::mobile($value) ?? mb_strtolower($value);
    }

    /** A 10-digit number without spaces or country code, or null when this is not one. */
    public static function mobile(?string $value): ?string
    {
        if (! preg_match('/^\+?[0-9\s\-]+$/', trim((string) $value))) {
            return null;
        }

        $digits = preg_replace('/\D/', '', (string) $value);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 10 ? $digits : null;
    }

    /**
     * A free username for an account. Deleted accounts keep theirs, so the table is read directly.
     */
    public static function usernameFor(int $customerId, ?string $contactNumber): string
    {
        $base = self::mobile($contactNumber) ?? 'member'.$customerId;
        $username = $base;

        for ($suffix = 2; DB::table('customer')->where('username', $username)->where('id', '!=', $customerId)->exists(); $suffix++) {
            $username = $base.'_'.$suffix;
        }

        return $username;
    }
}
