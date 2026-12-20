<?php

use Illuminate\Support\Facades\Schema;
use Modules\Customer\Models\Customer;

it('adds the is_new column with default 2', function () {
    expect(Schema::hasColumn('customer', 'is_new'))->toBeTrue();

    $customer = Customer::factory()->create();
    DB::table('customer')->where('id', $customer->id)->update(['is_new' => DB::raw('DEFAULT(is_new)')]);

    expect((int) DB::table('customer')->where('id', $customer->id)->value('is_new'))->toBe(2);
});

it('can be run again without error', function () {
    $migration = require base_path('Modules/Customer/database/migrations/2026_12_15_000001_add_is_new_to_customer_table.php');

    $migration->up();

    expect(Schema::hasColumn('customer', 'is_new'))->toBeTrue();
});
