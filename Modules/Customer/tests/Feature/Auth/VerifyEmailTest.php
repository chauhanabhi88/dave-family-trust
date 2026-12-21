<?php

use Modules\Customer\Contracts\RegistrationExtension;
use Modules\Customer\Models\Customer;
use Modules\Customer\Support\NullRegistrationExtension;

beforeEach(fn () => useCustomerDefaults());

function verifyLink(Customer $customer): string
{
    return route('customer.email.verification', ['id' => strtr(encrypt_It($customer->id), '+/=', '-_~')]);
}

it('verifies the email and, by default, enables the account', function () {
    $customer = Customer::factory()->newSignup()->create();

    $this->get(verifyLink($customer))
        ->assertRedirect(route('customer.login'))
        ->assertSessionHas('success', trans('customer::customer.messages.email_verification_success'));

    $customer->refresh();
    expect($customer->email_verified_at)->not->toBeNull()
        ->and((int) $customer->status)->toBe(config('core.enabled'))
        ->and((int) $customer->is_new)->toBe(config('customer.is_new.no'));
});

it('only stamps the verification when the extension leaves enabling to an admin', function () {
    app()->instance(RegistrationExtension::class, new class extends NullRegistrationExtension
    {
        public function onVerified(Customer $customer): void {}
    });
    $customer = Customer::factory()->newSignup()->create();

    $this->get(verifyLink($customer))
        ->assertSessionHas('success', trans('customer::customer.messages.email_verified_pending_approval'));

    $customer->refresh();
    expect($customer->email_verified_at)->not->toBeNull()
        ->and((int) $customer->status)->toBe(config('core.disabled'))
        ->and((int) $customer->is_new)->toBe(config('customer.is_new.yes'));
});

it('accepts links in the older base64 form too', function () {
    $customer = Customer::factory()->newSignup()->create();

    $this->get(route('customer.email.verification', ['id' => encrypt_It($customer->id)]))
        ->assertSessionHas('success');

    expect($customer->refresh()->email_verified_at)->not->toBeNull();
});

it('says so when the address is already verified', function () {
    $customer = Customer::factory()->create();

    $this->get(verifyLink($customer))
        ->assertSessionHas('success', trans('customer::customer.messages.email_verification_already_reg'));
});

it('flashes an error for an invalid link', function () {
    $this->get(route('customer.email.verification', ['id' => 'not-a-real-token']))
        ->assertRedirect(route('customer.login'))
        ->assertSessionHas('warning', trans('customer::customer.messages.email_verification_fail'));
});

it('builds verification links that contain no slash or percent-encoding', function () {
    foreach (range(1, 60) as $i) {
        $customer = Customer::factory()->newSignup()->make(['id' => $i * 37]);
        $link = verifyLink($customer);
        $segment = substr($link, strrpos($link, '/verify/') + 8);

        expect($segment)->not->toContain('/')->not->toContain('%');
        $this->get($link)->assertRedirect();
    }
});
