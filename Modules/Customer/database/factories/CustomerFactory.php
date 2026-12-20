<?php

namespace Modules\Customer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Modules\Customer\Models\Customer;

/**
 * Members authenticate as `Customer`. Every state keeps the default password "password".
 *
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'contact_number' => fake()->numerify('9#########'),
            'status' => config('core.enabled'),
            'is_new' => config('customer.is_new.no'),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    /**
     * A frontend signup that has not been verified or approved yet.
     */
    public function newSignup(): static
    {
        return $this->state(fn () => [
            'status' => config('core.disabled'),
            'is_new' => config('customer.is_new.yes'),
            'email_verified_at' => null,
        ]);
    }

    public function disabled(): static
    {
        return $this->state(fn () => ['status' => config('core.disabled')]);
    }
}
