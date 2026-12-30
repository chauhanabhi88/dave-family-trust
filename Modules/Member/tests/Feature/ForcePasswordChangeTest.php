<?php

use Illuminate\Http\UploadedFile;
use Modules\Customer\Models\Customer;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(fn () => memberTestSetup());

it('forces a flagged member to change their password when the setting is on', function () {
    setModuleSettings('member', ['force_password_change' => config('core.yes')]);
    $member = approvedMember();
    $member->setMustChangePassword(true);
    actingAsMember($member);

    $this->get(route('member.account.index'))
        ->assertRedirect(route('customer.change-password', updateUrlParams()));
});

it('lets a flagged member through when the setting is off', function () {
    setModuleSettings('member', ['force_password_change' => config('core.no')]);
    $member = approvedMember();
    $member->setMustChangePassword(true);
    actingAsMember($member);

    $this->get(route('member.account.index'))->assertOk();
});

it('does not force a member who has already chosen a password', function () {
    setModuleSettings('member', ['force_password_change' => config('core.yes')]);
    actingAsMember(approvedMember()); // not flagged (column default)

    $this->get(route('member.account.index'))->assertOk();
});

it('clears the flag once the member sets a new password', function () {
    setModuleSettings('member', ['force_password_change' => config('core.yes')]);
    $member = approvedMember();
    $member->setMustChangePassword(true);
    actingAsMember($member);

    $this->post(route('customer.update-password'), [
        'old_password' => 'password',
        'password' => 'NewStr0ng!Pass',
        'password_confirmation' => 'NewStr0ng!Pass',
    ])->assertSessionHas('success');

    expect($member->fresh()->mustChangePassword())->toBeFalse();
});

it('flags imported members to change their password', function () {
    actingAsAdmin();
    $file = UploadedFile::fake()->createWithContent('m.csv', "first_name,last_name,mobile\nRamesh,Patel,9876543210");
    $token = $this->post(route('admin.member.import.preview'), ['file' => $file])->viewData('token');
    $this->post(route('admin.member.import.run'), ['token' => $token]);

    expect(Customer::where('contact_number', '9876543210')->first()->mustChangePassword())->toBeTrue();
});

it('re-flags every member only on commit, leaving non-members alone', function () {
    $a = listedMember();
    $outsider = Customer::factory()->create();

    $this->artisan('member:force-password-change')->assertSuccessful();
    expect($a->customer->fresh()->mustChangePassword())->toBeFalse();

    $this->artisan('member:force-password-change', ['--commit' => true])->assertSuccessful();
    expect($a->customer->fresh()->mustChangePassword())->toBeTrue()
        ->and($outsider->fresh()->mustChangePassword())->toBeFalse();
});
