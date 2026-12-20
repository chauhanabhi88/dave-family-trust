<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Modules\Customer\Models\Customer;

it('needs a logged-in member to change a password', function () {
    $customer = Customer::factory()->create();

    $this->post(route('customer.update-password'), [
        'user_id' => encrypt_It($customer->id),
        'old_password' => 'password',
        'password' => 'N3w!Passw0rdx',
        'password_confirmation' => 'N3w!Passw0rdx',
        'cpassword' => 'N3w!Passw0rdx',
    ])->assertRedirect(route('customer.login'));

    expect(Hash::check('password', $customer->fresh()->password))->toBeTrue();
});

it('changes only the password and never the account state', function () {
    $member = Customer::factory()->create();
    $member->forceFill(['status' => config('core.disabled')])->save();
    $this->actingAs($member, 'customer');

    $this->post(route('customer.update-password'), [
        'old_password' => 'password',
        'password' => 'N3w!Passw0rdx',
        'password_confirmation' => 'N3w!Passw0rdx',
        'cpassword' => 'N3w!Passw0rdx',
        'status' => config('core.enabled'),
        'is_new' => config('customer.is_new.no'),
        'email_verified_at' => now()->toDateTimeString(),
    ]);

    $member->refresh();
    expect(Hash::check('N3w!Passw0rdx', $member->password))->toBeTrue()
        ->and((int) $member->status)->toBe(config('core.disabled'));
});

it('shows the same message for known and unknown addresses on the forgot form', function () {
    Notification::fake();
    $member = Customer::factory()->create();
    $payload = ['website_url' => '', 'form_ts' => encrypt(now()->subSeconds(10)->getTimestamp())];

    $known = $this->post(route('customer.forgot.post'), ['email' => $member->email] + $payload);
    $unknown = $this->post(route('customer.forgot.post'), ['email' => 'nobody@example.org'] + $payload);

    expect(session('success'))->toBe(trans('customer::customer.messages.mail_sent_success'));
    $known->assertSessionHas('success', trans('customer::customer.messages.mail_sent_success'));
    $unknown->assertSessionHas('success', trans('customer::customer.messages.mail_sent_success'));
});

it('renders the forgot-password page', function () {
    $this->get(route('customer.forgot'))->assertOk()->assertSee('name="website_url"', false);
});
