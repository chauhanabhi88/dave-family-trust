<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Customer\Models\Customer;
use Modules\Directory\Database\Seeders\IndiaDirectorySeeder;
use Modules\Member\Emails\MemberMail;
use Modules\Member\Models\MemberProfile;

/**
 * Countries and states, faked mail and disks, and email verification on.
 */
function memberTestSetup(): void
{
    Mail::fake();
    Storage::fake('public');
    Storage::fake('local');
    (new IndiaDirectorySeeder)->run();
    setModuleSettings('customer', ['email_verification' => 1, 'min_password_length' => 8, 'max_password_length' => 64]);
    setModuleSettings('member', ['notify_admin_email' => 'office@example.org']);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function signupPayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Asha',
        'last_name' => 'Patel',
        'email' => 'asha.patel@example.org',
        'contact_number' => '9876543210',
        'password' => 'Str0ng!Passw0rd',
        'password_confirmation' => 'Str0ng!Passw0rd',
        'gender' => 2,
        'date_of_birth' => '1990-04-15',
        'city' => 'Rajkot',
        'country_code' => 'IN',
        'state_code' => 'GJ',
        'website_url' => '',
        'form_ts' => encrypt(now()->subSeconds(10)->getTimestamp()),
    ], $overrides);
}

/**
 * The profile fields the My Account form posts, filled from what is live.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function accountPayload(MemberProfile $profile, array $overrides = []): array
{
    return array_merge([
        'first_name' => $profile->customer->first_name,
        'last_name' => $profile->customer->last_name,
        'contact_number' => $profile->customer->contact_number,
        'gender' => $profile->gender,
        'date_of_birth' => $profile->date_of_birth?->format('Y-m-d'),
        'city' => $profile->city,
        'country_code' => $profile->country_code,
    ], $overrides);
}

/**
 * The same form as an admin posts it.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function adminMemberPayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Kiran',
        'last_name' => 'Shah',
        'email' => 'kiran.shah@example.org',
        'contact_number' => '9876500000',
        'gender' => 1,
        'date_of_birth' => '20-01-1980',
        'city' => 'Surat',
        'country_code' => 'IN',
        'state_code' => 'GJ',
    ], $overrides);
}

/**
 * An approved member with a fixed, readable profile.
 *
 * @param  array<string, mixed>  $profile
 * @param  array<string, mixed>  $customer
 */
function listedMember(array $profile = [], array $customer = []): MemberProfile
{
    return MemberProfile::factory()->create($profile + ['customer_id' => Customer::factory()->create($customer)->id])->load('customer');
}

/**
 * Register through the website and hand back the new profile.
 *
 * @param  array<string, mixed>  $overrides
 */
function signUp(array $overrides = []): MemberProfile
{
    test()->post(route('customer.signuppost'), signupPayload($overrides))->assertSessionHasNoErrors();

    return MemberProfile::latest('id')->firstOrFail();
}

function photoUpload(string $name = 'photo.jpg', int $width = 800, int $height = 800): UploadedFile
{
    return UploadedFile::fake()->image($name, $width, $height);
}

function assertMemberMail(string $slug): void
{
    Mail::assertQueued(MemberMail::class, fn (MemberMail $mail) => $mail->slug === $slug);
}
