<?php

use Modules\Customer\Models\Customer;

it('builds the full name with and without a middle name', function () {
    $customer = Customer::factory()->make(['first_name' => 'Ramesh', 'middle_name' => 'Kantilal', 'last_name' => 'Patel']);
    expect($customer->full_name)->toBe('Ramesh Kantilal Patel');

    $customer->middle_name = null;
    expect($customer->full_name)->toBe('Ramesh Patel');
});

it('finds a member by name with or without the middle name', function (string $term) {
    $member = Customer::factory()->create(['first_name' => 'Ramesh', 'middle_name' => 'Kantilal', 'last_name' => 'Patel']);

    $query = Customer::query();
    Customer::whereNameLike($query, "%{$term}%");

    expect($query->pluck('id')->all())->toBe([$member->id]);
})->with(['Ramesh Patel', 'Ramesh Kantilal Patel', 'Kantilal Pat']);

it('splits the middle name out of the first name with the hand-over query', function () {
    $two = Customer::factory()->create(['first_name' => ' રમેશભાઈ કાંતિભાઈ ', 'last_name' => 'દવે']);
    $three = Customer::factory()->create(['first_name' => 'Ramesh Kanti Lal']);
    $one = Customer::factory()->create(['first_name' => 'Ramesh']);
    $done = Customer::factory()->create(['first_name' => 'Jay Kumar', 'middle_name' => 'Kept']);

    DB::statement("UPDATE customer
        SET middle_name = TRIM(SUBSTRING(TRIM(first_name), LOCATE(' ', TRIM(first_name)) + 1)),
            first_name = SUBSTRING_INDEX(TRIM(first_name), ' ', 1)
        WHERE (middle_name IS NULL OR middle_name = '') AND LOCATE(' ', TRIM(first_name)) > 0");

    expect($two->fresh()->only('first_name', 'middle_name'))->toBe(['first_name' => 'રમેશભાઈ', 'middle_name' => 'કાંતિભાઈ'])
        ->and($three->fresh()->only('first_name', 'middle_name'))->toBe(['first_name' => 'Ramesh', 'middle_name' => 'Kanti Lal'])
        ->and($one->fresh()->only('first_name', 'middle_name'))->toBe(['first_name' => 'Ramesh', 'middle_name' => null])
        ->and($done->fresh()->only('first_name', 'middle_name'))->toBe(['first_name' => 'Jay Kumar', 'middle_name' => 'Kept']);
});

it('keeps a middle name a member changes pending until it is approved', function () {
    memberTestSetup();
    $profile = listedMember();
    actingAsMember($profile->customer);

    $this->put(route('member.account.profile.update'), [
        'first_name' => $profile->customer->first_name,
        'middle_name' => 'Kantilal',
        'last_name' => $profile->customer->last_name,
        'contact_number' => $profile->customer->contact_number,
    ])->assertSessionHasNoErrors();

    expect($profile->customer->fresh()->middle_name)->toBeNull()
        ->and($profile->pendingRequest()->payload['customer']['middle_name'])->toBe('Kantilal');
});
