<?php

namespace Modules\Customer\Support;

/**
 * Outcome of a login gate check. `reason` is one of the REASON_* constants when login is refused.
 */
final class LoginGateResult
{
    public const REASON_NOT_VERIFIED = 'not_verified';

    public const REASON_AWAITING_APPROVAL = 'awaiting_approval';

    public const REASON_REJECTED = 'rejected';

    public const REASON_DEACTIVATED = 'deactivated';

    private function __construct(
        public readonly bool $allowed,
        public readonly ?string $reason = null,
        public readonly ?string $message = null,
    ) {}

    public static function allowed(): self
    {
        return new self(true);
    }

    public static function denied(string $reason, ?string $message = null): self
    {
        return new self(false, $reason, $message ?? trans('customer::customer.messages.'.self::messageKey($reason)));
    }

    private static function messageKey(string $reason): string
    {
        return match ($reason) {
            self::REASON_NOT_VERIFIED => 'not_verified',
            self::REASON_AWAITING_APPROVAL => 'awaiting_approval',
            self::REASON_REJECTED => 'registration_rejected',
            default => 'account_deactivated',
        };
    }
}
