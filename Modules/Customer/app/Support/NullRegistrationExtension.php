<?php

namespace Modules\Customer\Support;

use Modules\Customer\Contracts\RegistrationExtension;
use Modules\Customer\Models\Customer;

/**
 * Default behaviour with no Member module: verifying the email enables the account.
 */
class NullRegistrationExtension implements RegistrationExtension
{
    public function rules(): array
    {
        return [];
    }

    public function attributes(): array
    {
        return [];
    }

    public function afterRegister(Customer $customer, array $validated): void {}

    public function initialStatus(): int
    {
        return $this->emailVerificationIsOn()
            ? (int) config('core.disabled')
            : (int) config('core.enabled');
    }

    public function onVerified(Customer $customer): void
    {
        $customer->forceFill([
            'status' => config('core.enabled'),
            'is_new' => config('customer.is_new.no'),
        ])->save();
    }

    private function emailVerificationIsOn(): bool
    {
        return (int) settings('customer', 'email_verification', config('customer.email_verification.yes')) !== (int) config('customer.email_verification.no');
    }
}
