<?php

use Illuminate\Support\Facades\Schema;
use Modules\Customer\Models\Customer;
use Modules\User\Models\User;

it('runs module feature tests against a migrated database', function () {
    expect(Schema::hasTable('customer'))->toBeTrue()
        ->and(Schema::hasTable('admin'))->toBeTrue()
        ->and(Schema::hasTable('settings'))->toBeTrue();
});

it('lets the master admin reach the dashboard', function () {
    $admin = actingAsAdmin();

    expect($admin->hasRoleSlug('master_admin'))->toBeTrue();

    $this->get(route('admin.dashboard.index'))->assertOk();
});

it('refuses an admin who lacks the permission', function () {
    actingAsAdmin(['admin.user.index']);

    $this->get(route('admin.dashboard.index'))->assertForbidden();
});

it('builds members and admins from their factories', function () {
    $member = Customer::factory()->create();
    $admin = User::factory()->create();

    expect($member->status)->toBe(config('core.enabled'))
        ->and($member->email_verified_at)->not->toBeNull()
        ->and(Customer::factory()->unverified()->create()->email_verified_at)->toBeNull()
        ->and((int) Customer::factory()->disabled()->create()->status)->toBe(config('core.disabled'))
        ->and($admin->role)->not->toBeNull();
});
