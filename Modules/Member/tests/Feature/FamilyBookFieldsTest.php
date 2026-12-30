<?php

use Illuminate\Http\UploadedFile;
use Modules\Customer\Models\Customer;
use Modules\Member\Exports\MembersExport;
use Modules\Member\Models\MemberChangeRequest;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;
use Modules\User\Models\User;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(fn () => memberTestSetup());

function approver(): User
{
    return User::factory()->withRole(['admin.member_change.approve', 'admin.member_change.review'], 'approver')->create();
}

it('takes the new fields at signup and holds them for approval', function () {
    $profile = signUp(['gotra' => 'ગૌતમ', 'marital_status' => 2, 'home_address' => 'Raiya Road', 'alternate_mobile' => '9876500001', 'family_number' => 7]);

    expect($profile->gotra)->toBeNull()
        ->and($profile->family_number)->toBeNull()
        ->and($profile->pendingRequest()->payload['profile'])->toMatchArray(['gotra' => 'ગૌતમ', 'home_address' => 'Raiya Road', 'alternate_mobile' => '9876500001'])
        ->not->toHaveKey('family_number');
});

it('publishes new profile and family values only after approval', function () {
    $profile = listedMember();
    actingAsMember($profile->customer);

    $this->put(route('member.account.profile.update'), accountPayload($profile, ['gotra' => 'Gautam', 'marital_status' => 2, 'home_address' => 'Raiya Road', 'family_number' => 99]));
    $this->post(route('member.account.family.store'), ['name' => 'Meera', 'relationship' => 'daughter', 'marital_status' => 1, 'education' => 'B.Com', 'occupation' => 'Teacher']);
    $request = $profile->pendingRequest();

    expect($profile->fresh()->gotra)->toBeNull();
    $this->get(route('member.account.family'))->assertSee('Unmarried · B.Com · Teacher');

    test()->actingAs(approver(), 'web');
    $this->get(route('admin.member_change.review', $request->id))->assertOk()->assertSee('Gautam')->assertSee('B.Com');
    $this->post(route('admin.member_change.approve', $request->id))->assertSessionHas('success');

    expect($profile->fresh())->gotra->toBe('Gautam')->marital_status->toBe(2)->home_address->toBe('Raiya Road')->family_number->toBeNull()
        ->and($profile->family()->first())->marital_status->toBe(1)->education->toBe('B.Com')->occupation->toBe('Teacher');
});

it('keeps live family details when a waiting request was saved without them', function () {
    $profile = listedMember();
    $relative = MemberFamily::factory()->create(['member_profile_id' => $profile->id, 'education' => 'M.A.', 'occupation' => 'Retired', 'marital_status' => 2]);
    $request = MemberChangeRequest::factory()->create([
        'member_profile_id' => $profile->id,
        'payload' => ['family' => [['key' => 'm'.$relative->id, 'id' => $relative->id, '_action' => 'update', 'name' => 'New Name', 'relationship' => 'father']]],
        'changed_fields' => ['family'],
    ]);

    test()->actingAs(approver(), 'web');
    $this->get(route('admin.member_change.review', $request->id))->assertOk()->assertSee('New Name · Father · Married · M.A. · Retired');
    $this->post(route('admin.member_change.approve', $request->id))->assertSessionHas('success');

    expect($relative->fresh())->name->toBe('New Name')->education->toBe('M.A.')->occupation->toBe('Retired')->marital_status->toBe(2);
});

it('lets an admin set the family number and family details at once', function () {
    actingAsAdmin();

    $this->post(route('admin.member.store'), [
        'member' => adminMemberPayload(['family_number' => 4, 'gotra' => 'Moudgal', 'marital_status' => 2]),
        'family' => [['name' => 'Sita Shah', 'relationship' => 'wife', 'marital_status' => 2, 'education' => 'M.Com', 'occupation' => 'Homemaker']],
    ])->assertSessionHas('success');

    $profile = MemberProfile::latest('id')->firstOrFail();

    expect($profile)->family_number->toBe(4)->gotra->toBe('Moudgal')
        ->and($profile->family()->first())->education->toBe('M.Com')->marital_status->toBe(2);

    $this->get(route('admin.member.view', $profile->id))->assertOk()->assertSee('Moudgal')->assertSee('M.Com');
    $this->get(route('admin.member.edit', $profile->id))->assertOk()->assertSee('name="member[family_number]"', false)->assertSee('value="M.Com"', false);
});

it('shows the gotra publicly but keeps address and second mobile private', function () {
    $profile = listedMember(['gotra' => 'Gautam', 'home_address' => 'Secret Lane 11', 'alternate_mobile' => '9000000001']);

    $this->get(route('member.profile', $profile->slug))->assertOk()->assertSee('Gautam')->assertDontSee('Secret Lane 11')->assertDontSee('9000000001');
});

it('imports the new columns, including the wording of the printed book', function () {
    actingAsAdmin();
    $csv = implode("\n", [
        'first_name,last_name,email,family_number,gotra,marital_status,home_address,alternate_mobile',
        'Amit,Dave,amit@example.org,6,ગૌતમ,પરણિત,Avantika Park,9879000001',
    ]);
    $token = $this->post(route('admin.member.import.preview'), ['file' => UploadedFile::fake()->createWithContent('members.csv', $csv)])->viewData('token');

    $this->post(route('admin.member.import.run'), ['token' => $token])->assertSessionHas('success');

    expect(Customer::where('email', 'amit@example.org')->firstOrFail()->memberProfile)
        ->family_number->toBe(6)->gotra->toBe('ગૌતમ')->marital_status->toBe(2)->home_address->toBe('Avantika Park')->alternate_mobile->toBe('9879000001');
});

it('exports one value for every column', function () {
    $profile = listedMember(['family_number' => 5, 'gotra' => 'Gautam', 'marital_status' => 2]);
    MemberFamily::factory()->create(['member_profile_id' => $profile->id, 'education' => 'B.A.']);

    [$members, $family] = (new MembersExport(MemberProfile::with(['customer', 'family'])->get()))->sheets();

    expect(array_combine(MembersExport::PROFILE_COLUMNS, $members->array()[0]))->toMatchArray(['family_number' => 5, 'gotra' => 'Gautam', 'marital_status' => 'Married'])
        ->and(array_combine(MembersExport::FAMILY_COLUMNS, $family->array()[0]))->toMatchArray(['education' => 'B.A.']);
});
