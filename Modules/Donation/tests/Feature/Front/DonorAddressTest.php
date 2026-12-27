<?php

use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberProfile;

require_once __DIR__.'/../../support.php';

beforeEach(fn () => approvedPaymentDetails());

it('prefills the address of a logged-in member from the member profile', function () {
    $member = Customer::factory()->create();
    MemberProfile::factory()->create(['customer_id' => $member->id, 'home_address' => '7, Sardar Nagar, Rajkot']);

    $this->actingAs($member, 'customer')->get(route('donation.index'))
        ->assertOk()
        ->assertSee('name="donor_address"', false)
        ->assertSee('7, Sardar Nagar, Rajkot');
});

it('opens for a member without a member profile', function () {
    $this->actingAs(Customer::factory()->create(), 'customer')->get(route('donation.index'))->assertOk();
});
