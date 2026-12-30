<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Member\Emails\MemberMail;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberFamily;
use Modules\User\Models\User;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(fn () => memberTestSetup());

it('renders the account pages for the signed-in member', function () {
    $profile = listedMember();
    MemberFamily::factory()->create(['member_profile_id' => $profile->id, 'name' => 'Ravi Patel']);
    actingAsMember($profile->customer);

    $this->get(route('member.account.index'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->get(route('member.account.profile'))->assertOk()->assertSee('name="gotra"', false);
    $this->get(route('member.account.family'))->assertOk()->assertSee('Ravi Patel');
});

it('holds a profile edit back until it is approved', function () {
    $profile = listedMember(['gotra' => 'Rajkot']);
    actingAsMember($profile->customer);

    $this->put(route('member.account.profile.update'), accountPayload($profile, ['gotra' => 'Surat', 'photo' => photoUpload()]))
        ->assertRedirect(route('member.account.index'))
        ->assertSessionHas('success');

    $request = $profile->pendingRequest();
    expect($profile->fresh()->gotra)->toBe('Rajkot')
        ->and($profile->fresh()->photo)->toBeNull()
        ->and($request->type)->toBe(config('member.change_request.type.update'))
        ->and($request->changed_fields)->toEqualCanonicalizing(['gotra', 'photo']);
    assertMemberMail('member-profile-submitted-admin');
    $this->get(route('member.profile', $profile->slug))->assertSee('Rajkot')->assertDontSee('Surat');
    $this->get(route('member.account.profile'))->assertSee('value="Surat"', false);
});

it('collects further edits into the one pending request and mails only once', function () {
    $profile = listedMember(['gotra' => 'Rajkot']);
    actingAsMember($profile->customer);

    $this->put(route('member.account.profile.update'), accountPayload($profile, ['gotra' => 'Surat']));
    $this->put(route('member.account.profile.update'), accountPayload($profile, ['gotra' => 'Surat', 'occupation' => 'Teacher']));
    $this->post(route('member.account.family.store'), ['name' => 'Meera', 'relationship' => 'daughter']);

    expect(MemberChangeRequest::count())->toBe(1)
        ->and($profile->pendingRequest()->changed_fields)->toEqualCanonicalizing(['gotra', 'occupation', 'family']);
    Mail::assertQueued(MemberMail::class, 1);
});

it('drops the request when everything is put back as it was', function () {
    $profile = listedMember(['gotra' => 'Rajkot']);
    actingAsMember($profile->customer);

    $this->put(route('member.account.profile.update'), accountPayload($profile, ['gotra' => 'Surat']));
    $this->put(route('member.account.profile.update'), accountPayload($profile));

    expect(MemberChangeRequest::count())->toBe(0);
});

it('stages adding, editing and removing family, and applies them on approval', function () {
    $profile = listedMember();
    $keep = MemberFamily::factory()->create(['member_profile_id' => $profile->id, 'name' => 'Ravi Patel', 'relationship' => 'son']);
    $drop = MemberFamily::factory()->create(['member_profile_id' => $profile->id, 'name' => 'Old Entry']);
    actingAsMember($profile->customer);

    $this->post(route('member.account.family.store'), ['name' => 'Meera Patel', 'relationship' => 'daughter', 'date_of_birth' => '2015-06-01', 'photo' => photoUpload()]);
    $this->put(route('member.account.family.update', 'm'.$keep->id), ['name' => 'Ravi A Patel', 'relationship' => 'son']);
    $this->delete(route('member.account.family.destroy', 'm'.$drop->id));

    expect($profile->family()->pluck('name')->all())->toEqualCanonicalizing(['Ravi Patel', 'Old Entry']);
    $request = $profile->pendingRequest();
    expect($request->payload['family'])->toHaveCount(3);

    test()->actingAs(User::factory()->withRole(['admin.member_change.approve'], 'approver')->create(), 'web');
    $this->post(route('admin.member_change.approve', $request->id))->assertSessionHas('success');

    expect($profile->family()->pluck('name')->all())->toEqualCanonicalizing(['Ravi A Patel', 'Meera Patel']);
    $added = $profile->family()->where('name', 'Meera Patel')->first();
    Storage::disk('public')->assertExists($added->photo);
});

it('leaves live data alone and removes the pending photo when a change is rejected', function () {
    $profile = listedMember(['gotra' => 'Rajkot']);
    actingAsMember($profile->customer);
    $this->put(route('member.account.profile.update'), accountPayload($profile, ['gotra' => 'Surat', 'photo' => photoUpload()]));
    $request = $profile->pendingRequest();
    $pending = $request->payload['profile']['photo']['path'];

    test()->actingAs(User::factory()->withRole(['admin.member_change.approve'], 'approver')->create(), 'web');
    $this->post(route('admin.member_change.reject', $request->id), ['note' => 'Please send a clearer photo']);

    expect($profile->fresh()->gotra)->toBe('Rajkot')
        ->and($request->fresh()->status)->toBe(config('member.change_request.status.rejected'));
    Storage::disk('public')->assertMissing($pending);
    assertMemberMail('member-profile-rejected');

    test()->actingAs($profile->customer->fresh(), 'customer');
    $this->get(route('member.account.index'))->assertSee('Please send a clearer photo');
});

it('changes the password at once, with no approval', function () {
    $profile = listedMember();
    actingAsMember($profile->customer);

    $this->post(route('customer.update-password'), [
        'user_id' => encrypt_It($profile->customer_id),
        'old_password' => 'password',
        'password' => 'N3w!Passw0rdx',
        'password_confirmation' => 'N3w!Passw0rdx',
    ]);

    expect(Hash::check('N3w!Passw0rdx', $profile->customer->fresh()->password))->toBeTrue()
        ->and(MemberChangeRequest::count())->toBe(0);
});

it('will not let one member touch the family of another', function () {
    $mine = listedMember();
    $other = listedMember();
    $relative = MemberFamily::factory()->create(['member_profile_id' => $other->id, 'name' => 'Not Yours']);
    actingAsMember($mine->customer);

    $this->put(route('member.account.family.update', 'm'.$relative->id), ['name' => 'Hacked', 'relationship' => 'son'])->assertNotFound();
    $this->delete(route('member.account.family.destroy', 'm'.$relative->id))->assertNotFound();

    expect($relative->fresh()->name)->toBe('Not Yours')
        ->and(MemberChangeRequest::count())->toBe(0);
});

it('stops at the family limit', function () {
    setModuleSettings('member', ['max_family_members' => 1]);
    $profile = listedMember();
    MemberFamily::factory()->create(['member_profile_id' => $profile->id]);
    actingAsMember($profile->customer);

    $this->post(route('member.account.family.store'), ['name' => 'Extra', 'relationship' => 'son'])->assertSessionHas('error');

    expect(MemberChangeRequest::count())->toBe(0);
});

it('signs out a member who has been deactivated', function () {
    $profile = listedMember();
    actingAsMember($profile->customer);
    $profile->customer->forceFill(['status' => config('core.disabled')])->save();

    $this->get(route('member.account.index'))->assertRedirect(route('customer.login'))->assertSessionHas('error');
    $this->assertGuest('customer');
});

it('sends the old account pages to the new ones', function () {
    actingAsMember(listedMember()->customer);

    $this->get(route('customer.myaccount'))->assertRedirect(route('member.account.index'));
});
