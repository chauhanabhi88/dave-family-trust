<?php

use Modules\Customer\Database\Seeders\CustomerSettingsSeeder;

it('seeds the member defaults and keeps values that are already set', function () {
    setModuleSettings('customer', ['min_password_length' => 10, 'max_password_length' => '']);

    (new CustomerSettingsSeeder)->run();
    (new CustomerSettingsSeeder)->run();

    expect(settings('customer'))->toMatchArray([
        'email_verification' => 1,
        'min_password_length' => 10,
        'max_password_length' => 64,
        'max_upload_size' => 2048,
        'image_type' => 'jpg,jpeg,png,webp',
    ]);
});

it('has a customer guard backed by the customer provider', function () {
    expect(config('auth.guards.customer.driver'))->toBe('session')
        ->and(config('auth.guards.customer.provider'))->toBe('customer')
        ->and(config('auth.passwords.customers.provider'))->toBe('customer');
});
