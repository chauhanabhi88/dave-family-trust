<?php

use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Customer\Models\Customer;
use Modules\Member\Exports\MembersExport;
use Modules\Member\Models\MemberFamily;
use Modules\Member\Models\MemberProfile;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(function () {
    memberTestSetup();
    actingAsAdmin();
});

/**
 * @param  list<string>  $lines
 */
function membersCsv(array $lines): UploadedFile
{
    $heading = 'id,first_name,last_name,email,mobile,gender,date_of_birth,gotra,occupation';

    return UploadedFile::fake()->createWithContent('members.csv', implode("\n", [$heading, ...$lines]));
}

/**
 * Preview with updating on, confirm, and hand back the previewed rows.
 *
 * @return list<array<string, mixed>>
 */
function importUpdating(UploadedFile $file): array
{
    $preview = test()->post(route('admin.member.import.preview'), ['file' => $file, 'update_existing' => 1])->assertOk();

    test()->post(route('admin.member.import.run'), ['token' => $preview->viewData('token'), 'update_existing' => 1])
        ->assertRedirect(route('admin.member.index'));

    return $preview->viewData('rows');
}

function savedMember(array $profile = [], array $customer = []): MemberProfile
{
    return listedMember(
        $profile + ['gotra' => 'Gautam', 'occupation' => 'Business'],
        $customer + ['first_name' => 'Ramesh', 'last_name' => 'Patel', 'email' => 'ramesh@example.org', 'contact_number' => '9876543210'],
    );
}

it('updates only the values that changed and keeps what the file leaves blank', function () {
    $member = savedMember();

    $rows = importUpdating(membersCsv([',Ramesh,Patel,RAMESH@example.org,9000000000,,,,Farming']));

    expect($rows[0]['status'])->toBe('update')
        ->and($rows[0]['changes'])->toHaveCount(2)
        ->and($member->customer->fresh()->contact_number)->toBe('9000000000')
        ->and($member->customer->fresh()->email)->toBe('ramesh@example.org')
        ->and($member->fresh()->occupation)->toBe('Farming')
        ->and($member->fresh()->gotra)->toBe('Gautam')
        ->and(Customer::count())->toBe(1);
});

it('reports a row that matches what is saved as unchanged', function () {
    savedMember();

    $rows = importUpdating(membersCsv([',Ramesh,Patel,ramesh@example.org,9876543210,,,Gautam,Business']));

    expect($rows[0]['status'])->toBe('unchanged');
});

it('leaves existing members alone when updating is not asked for', function () {
    $member = savedMember();
    $file = membersCsv([',Ramesh,Patel,ramesh@example.org,9000000000,,,,Farming']);

    $preview = $this->post(route('admin.member.import.preview'), ['file' => $file]);
    $this->post(route('admin.member.import.run'), ['token' => $preview->viewData('token')]);

    expect($preview->viewData('rows')[0]['status'])->toBe('skip')
        ->and($member->fresh()->occupation)->toBe('Business');
});

it('matches a member without a real email by name and mobile, and gives them the address', function () {
    $member = savedMember(customer: ['email' => 'noemail+abc@trust.invalid']);

    importUpdating(membersCsv([',Ramesh,Patel,ramesh.new@example.org,9876543210,,,,Farming']));

    expect($member->customer->fresh()->email)->toBe('ramesh.new@example.org')
        ->and($member->fresh()->occupation)->toBe('Farming')
        ->and(Customer::count())->toBe(1);
});

it('matches by the exported id when the mobile number changed', function () {
    $member = savedMember(customer: ['email' => 'noemail+abc@trust.invalid']);

    importUpdating(membersCsv(["{$member->id},Ramesh,Patel,,9000000000,,,,"]));

    expect($member->customer->fresh()->contact_number)->toBe('9000000000')
        ->and(Customer::count())->toBe(1);
});

it('never renames a member because someone else shares the address', function () {
    $member = savedMember();

    $rows = importUpdating(membersCsv([',Sita,Shah,ramesh@example.org,9000000000,,,,']));

    expect($rows[0]['status'])->toBe('skip')
        ->and($member->customer->fresh()->first_name)->toBe('Ramesh')
        ->and($member->customer->fresh()->contact_number)->toBe('9876543210');
});

it('skips a second row about the same member and members awaiting approval', function () {
    $member = savedMember();
    savedMember(['approved_at' => null], ['first_name' => 'Mina', 'email' => 'mina@example.org']);

    $rows = importUpdating(membersCsv([
        ',Ramesh,Patel,,9876543210,,,,Farming',
        "{$member->id},Ramesh,Patel,,,,,,Teaching",
        ',Mina,Patel,mina@example.org,,,,,Farming',
    ]));

    expect(array_column($rows, 'status'))->toBe(['update', 'skip', 'skip'])
        ->and($member->fresh()->occupation)->toBe('Farming');
});

it('changes nothing when an export is imported back unedited', function () {
    $member = savedMember(['gender' => 1, 'date_of_birth' => '1975-08-15', 'marital_status' => 2]);
    MemberFamily::factory()->create(['member_profile_id' => $member->id, 'name' => 'Sita Patel', 'relationship' => 'daughter_in_law']);
    $export = Excel::raw(new MembersExport(MemberProfile::with(['customer', 'family'])->get()), Maatwebsite\Excel\Excel::XLSX);

    $rows = importUpdating(UploadedFile::fake()->createWithContent('members.xlsx', $export));

    expect($rows[0]['changes'])->toBe([])
        ->and($rows[0]['status'])->toBe('unchanged');
});

it('updates and adds relatives without removing the others', function () {
    $member = savedMember();
    $wife = MemberFamily::factory()->create(['member_profile_id' => $member->id, 'name' => 'Sita Patel', 'relationship' => 'wife', 'occupation' => 'Homemaker']);
    $son = MemberFamily::factory()->create(['member_profile_id' => $member->id, 'name' => 'Om Patel', 'relationship' => 'son']);
    $wife->occupation = 'Teacher';
    $edited = new MembersExport(collect([$member->fresh()->load('customer')->setRelation('family', collect([
        $wife,
        new MemberFamily(['name' => 'Diya Patel', 'relationship' => 'daughter']),
    ]))]));

    importUpdating(UploadedFile::fake()->createWithContent('members.xlsx', Excel::raw($edited, Maatwebsite\Excel\Excel::XLSX)));

    expect($wife->fresh()->occupation)->toBe('Teacher')
        ->and($son->fresh())->not->toBeNull()
        ->and($member->family()->pluck('name')->all())->toContain('Diya Patel')
        ->and($member->family()->count())->toBe(3);
});
