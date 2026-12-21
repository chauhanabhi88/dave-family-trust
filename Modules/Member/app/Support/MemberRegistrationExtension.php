<?php

namespace Modules\Member\Support;

use Illuminate\Http\UploadedFile;
use Modules\Customer\Contracts\RegistrationExtension;
use Modules\Customer\Models\Customer;
use Modules\Member\Services\MemberNotifier;
use Modules\Member\Services\MemberRegistrar;

/**
 * Adds the profile fields to signup and puts every new member in the approval queue.
 */
class MemberRegistrationExtension implements RegistrationExtension
{
    public function __construct(private MemberRegistrar $registrar, private MemberNotifier $notifier) {}

    public function rules(): array
    {
        return ProfileRules::registration((string) request()->input('country_code'));
    }

    public function attributes(): array
    {
        return ProfileRules::attributes();
    }

    public function afterRegister(Customer $customer, array $validated): void
    {
        $photo = $validated['photo'] ?? null;
        $values = ProfileRules::values($validated);
        // Name and mobile are already on the customer row.
        unset($values['first_name'], $values['last_name'], $values['contact_number']);

        $this->registrar->pending($customer, $values, $photo instanceof UploadedFile ? $photo : null);
        $this->notifier->registrationReceived($customer);
    }

    public function initialStatus(): int
    {
        return (int) config('core.disabled');
    }

    /**
     * Verifying the email only proves the address; approval is what enables the account.
     */
    public function onVerified(Customer $customer): void {}
}
