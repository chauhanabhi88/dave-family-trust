<?php

use Modules\Customer\Contracts\StatusChangeGuard;
use Modules\Customer\Models\Customer;

function denyEnabling(): void
{
    app()->instance(StatusChangeGuard::class, new class implements StatusChangeGuard
    {
        public function canEnable(Customer $customer): bool
        {
            return false;
        }
    });
}

beforeEach(fn () => actingAsAdmin());

it('keeps the account disabled and explains why when enabling is not allowed', function () {
    denyEnabling();
    $customer = Customer::factory()->newSignup()->create();

    $response = $this->post(route('admin.customer.update_status'), [
        'id' => $customer->id,
        'status' => config('core.enabled'),
    ]);

    expect((int) $customer->fresh()->status)->toBe(config('core.disabled'));
    expect($response->json('message'))->toBe(trans('customer::customer.messages.approve_in_queue'));
});

it('enables the account when the guard allows it', function () {
    $customer = Customer::factory()->newSignup()->create();

    $this->post(route('admin.customer.update_status'), [
        'id' => $customer->id,
        'status' => config('core.enabled'),
    ]);

    expect((int) $customer->fresh()->status)->toBe(config('core.enabled'));
});

it('still lets an admin disable an account while enabling is denied', function () {
    denyEnabling();
    $customer = Customer::factory()->create();

    $this->post(route('admin.customer.update_status'), ['id' => $customer->id, 'status' => config('core.disabled')]);

    expect((int) $customer->fresh()->status)->toBe(config('core.disabled'));
});

it('blocks enabling through the edit form too', function () {
    denyEnabling();
    $customer = Customer::factory()->newSignup()->create();

    $this->put(route('admin.customer.update', ['id' => $customer->id]), [
        'customer' => [
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'email' => $customer->email,
            'contact_number' => $customer->contact_number,
            'status' => 'on',
        ],
    ])->assertSessionHas('warning', trans('customer::customer.messages.approve_in_queue'));

    expect((int) $customer->fresh()->status)->toBe(config('core.disabled'));
});
