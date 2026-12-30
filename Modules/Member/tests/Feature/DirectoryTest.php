<?php

use Illuminate\Support\Facades\DB;
use Modules\Customer\Models\Customer;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(fn () => memberTestSetup());

it('lists only approved, active members, sorted by name', function () {
    listedMember([], ['first_name' => 'Zara']);
    listedMember([], ['first_name' => 'Amit']);
    MemberProfile::factory()->pendingRegistration()->create(['customer_id' => Customer::factory()->newSignup()->create(['first_name' => 'Waiting'])->id]);
    listedMember([], ['first_name' => 'Inactive', 'status' => config('core.disabled')]);
    listedMember([], ['first_name' => 'Removed'])->customer->delete();

    $this->get(route('member.directory'))
        ->assertOk()
        ->assertSeeInOrder(['Amit', 'Zara'])
        ->assertDontSee('Waiting')
        ->assertDontSee('Inactive')
        ->assertDontSee('Removed');

    $this->get(route('member.directory', ['sort' => 'name_desc']))->assertSeeInOrder(['Zara', 'Amit']);
});

it('shows age but never the date of birth, and escapes what the member wrote', function () {
    $profile = listedMember(['date_of_birth' => '1980-03-17', 'about_me' => '<script>alert(1)</script> Hello']);
    MemberFamily::factory()->create(['member_profile_id' => $profile->id, 'name' => 'Ravi Patel', 'date_of_birth' => '2010-09-23']);

    $this->get(route('member.profile', $profile->slug))
        ->assertOk()
        ->assertSee((string) $profile->age)
        ->assertSee('Ravi Patel')
        ->assertDontSee('1980-03-17')
        ->assertDontSee('17-03-1980')
        ->assertDontSee('2010-09-23')
        ->assertDontSee('23-09-2010')
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('answers 404 for a member who is not listed', function () {
    $inactive = listedMember([], ['status' => config('core.disabled')]);

    $this->get(route('member.profile', $inactive->slug))->assertNotFound();
    $this->get(route('member.profile', 'nobody-here'))->assertNotFound();
});

it('asks for a login when the Trust has made the directory private', function () {
    $profile = listedMember();
    setModuleSettings('member', ['directory_requires_login' => config('core.yes')]);

    $this->get(route('member.directory'))->assertRedirect(route('customer.login'));
    $this->get(route('member.profile', $profile->slug))->assertRedirect(route('customer.login'));

    actingAsMember($profile->customer);
    $this->get(route('member.directory'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
});

it('does not run a query per member', function () {
    foreach (range(1, 2) as $i) {
        listedMember();
    }
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        test()->get(route('member.directory'))->assertOk();

        return count(DB::getQueryLog());
    };
    $count();
    $few = $count();

    foreach (range(1, 6) as $i) {
        listedMember();
    }

    expect($count())->toBe($few);
});

it('shows contact details and marital status to a logged-in member only', function () {
    $profile = listedMember(
        [
            'marital_status' => 2, 'home_address' => '14 Home Street', 'alternate_mobile' => '9000000002',
            'business_phone' => '9000000003', 'business_address' => '7 Market Road',
        ],
        ['contact_number' => '9000000001', 'email' => 'reach.me@example.com'],
    );
    $private = ['9000000001', '9000000002', '9000000003', '14 Home Street', '7 Market Road', 'reach.me@example.com', 'Married'];

    $guest = $this->get(route('member.profile', $profile->slug))->assertOk()->assertSee('to see contact details');
    foreach ($private as $value) {
        $guest->assertDontSee($value);
    }

    actingAsMember();
    $signedIn = $this->get(route('member.profile', $profile->slug))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertDontSee('to see contact details');
    foreach ($private as $value) {
        $signedIn->assertSee($value);
    }
});

it('hides the placeholder address of a member without an email', function () {
    $profile = listedMember([], ['email' => 'imported-1@members.invalid']);
    actingAsMember();

    $this->get(route('member.profile', $profile->slug))->assertOk()->assertDontSee('imported-1@members.invalid');
});
