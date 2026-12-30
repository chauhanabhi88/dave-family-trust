<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Modules\Customer\Models\Customer;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(fn () => memberTestSetup());

/**
 * No shared, known default password may be baked into the application: a single leak must not
 * unlock every member account (Finding 2 of the 2026-12-30 security assessment).
 */
it('ships no committed default member password', function () {
    expect((string) config('member.default_password'))->toBe('');
});

it('gives each imported member a unique password that is not the old shipped default', function () {
    actingAsAdmin();

    $csv = implode("\n", [
        'first_name,last_name,email,mobile,gender,date_of_birth,city,state,country',
        'Ramesh,Patel,ramesh@example.org,9876543210,Male,15-08-1975,Rajkot,Gujarat,India',
        'Sunita,Patel,sunita@example.org,9876500000,Female,12-02-1980,Surat,Gujarat,India',
    ]);
    $file = UploadedFile::fake()->createWithContent('members.csv', $csv);

    $token = $this->post(route('admin.member.import.preview'), ['file' => $file])->viewData('token');
    $this->post(route('admin.member.import.run'), ['token' => $token])
        ->assertRedirect(route('admin.member.index'));

    $hashes = Customer::whereIn('email', ['ramesh@example.org', 'sunita@example.org'])
        ->pluck('password');

    expect($hashes)->toHaveCount(2)
        ->and($hashes->unique())->toHaveCount(2); // no two members share a hash

    foreach ($hashes as $hash) {
        expect(Hash::check('abcd@123', $hash))->toBeFalse(); // the old committed default is dead
    }
});
