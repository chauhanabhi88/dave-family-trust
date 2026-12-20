<?php

namespace Modules\Customer\Contracts;

use Modules\Customer\Models\Customer;

/**
 * Lets another module add fields and behaviour to frontend registration without
 * Customer depending on it.
 */
interface RegistrationExtension
{
    /**
     * Extra validation rules merged into the register request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /**
     * Extra attribute names for the validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array;

    /**
     * Called right after the customer row is created.
     *
     * @param  array<string, mixed>  $validated
     */
    public function afterRegister(Customer $customer, array $validated): void;

    /**
     * The `customer.status` a new signup starts with.
     */
    public function initialStatus(): int;

    /**
     * Called once the member has verified their email address.
     */
    public function onVerified(Customer $customer): void;
}
