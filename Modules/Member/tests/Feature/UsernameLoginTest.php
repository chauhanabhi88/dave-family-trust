<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Customer\Models\Customer;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(fn () => memberTestSetup());

function logIn(string $identifier, string $password = 'password')
{
    return test()->post(route('customer.loginpost'), ['email' => $identifier, 'password' => $password]);
}

it('gives every account a username from the mobile number', function () {
    $first = Customer::factory()->create(['contact_number' => '+91 98765-43210']);
    $second = Customer::factory()->create(['contact_number' => '9876543210']);
    $none = Customer::factory()->create(['contact_number' => null]);

    expect($first->fresh()->username)->toBe('9876543210')
        ->and($second->fresh()->username)->toBe('9876543210_2')
        ->and($none->fresh()->username)->toBe('member'.$none->id);
});

it('logs a member in with the username or the email', function (string $identifier) {
    $member = listedMember(customer: ['email' => 'asha@example.org', 'contact_number' => '9876543210']);

    logIn($identifier)->assertSessionHasNoErrors();

    expect(Auth::guard('customer')->id())->toBe($member->customer_id);
})->with(['9876543210', '+91 98765 43210', 'asha@example.org']);

it('refuses a wrong password and an unknown username', function () {
    listedMember(customer: ['contact_number' => '9876543210']);

    logIn('9876543210', 'wrong')->assertSessionHas('error', trans('customer::customer.messages.wrong_credentials'));
    logIn('9000000000')->assertSessionHas('error', trans('customer::customer.messages.wrong_credentials'));

    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('still holds back a member who is not approved', function () {
    listedMember(['approved_at' => null], ['contact_number' => '9876543210']);

    logIn('9876543210')->assertSessionHas('error');

    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('counts failed tries per account, however it is typed', function () {
    $member = listedMember(customer: ['email' => 'asha@example.org', 'contact_number' => '9876543210']);
    RateLimiter::clear('customer-login|asha@example.org|127.0.0.1');

    foreach (['asha@example.org', '9876543210', '98765 43210', 'asha@example.org', '9876543210'] as $identifier) {
        logIn($identifier, 'wrong');
    }
    logIn('+91 9876543210');

    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('sets the default password only when told to commit', function () {
    // The command now refuses to run unless an operator explicitly configures a bootstrap password.
    config(['member.default_password' => 'abcd@123']);
    $member = listedMember();
    $outsider = Customer::factory()->create();

    $this->artisan('member:set-default-password')->assertSuccessful();
    expect(Hash::check('password', $member->customer->fresh()->password))->toBeTrue();

    $this->artisan('member:set-default-password', ['--commit' => true])->assertSuccessful();
    expect(Hash::check('abcd@123', $member->customer->fresh()->password))->toBeTrue()
        ->and(Hash::check('password', $outsider->fresh()->password))->toBeTrue();
});

it('lets an imported member log in with the mobile number and the configured password', function () {
    // With a bootstrap password configured, the whole file shares it (random otherwise).
    config(['member.default_password' => 'Shared@Pass1']);
    actingAsAdmin();
    $file = UploadedFile::fake()->createWithContent('m.csv', "first_name,last_name,mobile\nRamesh,Patel,9876543210");
    $token = $this->post(route('admin.member.import.preview'), ['file' => $file])->viewData('token');
    $this->post(route('admin.member.import.run'), ['token' => $token]);

    // force_password_change setting is off by default, so login is not interrupted.
    logIn('9876543210', 'Shared@Pass1')->assertSessionHasNoErrors();

    expect(Auth::guard('customer')->check())->toBeTrue();
});
