<?php

use Illuminate\Support\Facades\Route;
use Modules\Customer\Models\Customer;
use Modules\Settings\Models\Settings;
use Modules\User\Models\User;

/**
 * Sign in as a backend (admin) user.
 *
 * `['*']` creates a `master_admin` holding every permission that any route asks for with `can:`.
 * Anything else creates a role holding exactly those permission keys.
 *
 * @param  array<int, string>  $permissions
 */
function actingAsAdmin(array $permissions = ['*']): User
{
    $slug = 'test-role';

    if ($permissions === ['*']) {
        $slug = 'master_admin';
        $permissions = collect(Route::getRoutes()->getRoutes())
            ->flatMap(fn ($route) => $route->middleware())
            ->filter(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'can:'))
            ->map(fn (string $middleware) => substr($middleware, 4))
            ->unique()
            ->values()
            ->all();
    }

    $admin = User::factory()->withRole($permissions, $slug)->create();

    test()->actingAs($admin);

    return $admin;
}

/**
 * Sign in as a member on the `customer` guard (the guard itself is added in the Customer fixes).
 */
function actingAsMember(?Customer $customer = null): Customer
{
    $customer ??= approvedMember();

    test()->actingAs($customer, 'customer');

    return $customer;
}

/**
 * An enabled member with a verified email. The Member module later adds the approved profile.
 *
 * @param  array<string, mixed>  $attributes
 */
function approvedMember(array $attributes = []): Customer
{
    return Customer::factory()->create($attributes);
}

/**
 * Merge keys into a module's `settings` row (the JSON the settings() helper reads).
 *
 * @param  array<string, mixed>  $values
 */
function setModuleSettings(string $module, array $values): void
{
    $row = Settings::firstOrNew(['name' => $module]);
    $current = $row->exists ? (json_decode((string) $row->value, true) ?: []) : [];
    $row->value = json_encode(array_merge($current, $values));
    $row->save();
}
