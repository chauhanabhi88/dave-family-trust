<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Customer\Contracts\StatusChangeGuard;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Models\Customer;
use Modules\Customer\Support\LoginGateResult;

require_once __DIR__.'/../MemberHelpers.php';

beforeEach(fn () => memberTestSetup());

function memberLogin(string $email = 'asha.patel@example.org')
{
    return test()->post(route('customer.loginpost'), ['email' => $email, 'password' => 'Str0ng!Passw0rd']);
}

function verifyMemberEmail(Customer $customer)
{
    return test()->get(route('customer.email.verification', ['id' => strtr(encrypt_It($customer->id), '+/=', '-_~')]));
}

it('renders the signup form with the profile fields and the anti-bot field', function () {
    $this->get(route('customer.signup'))
        ->assertOk()
        ->assertSee('name="website_url"', false)
        ->assertSee('name="form_ts"', false)
        ->assertSee('name="gender"', false)
        ->assertSee('name="photo"', false);
});

it('puts a website signup into the approval queue without publishing anything', function () {
    $profile = signUp(['photo' => photoUpload()]);
    $customer = $profile->customer;
    $request = $profile->pendingRequest();

    expect((int) $customer->status)->toBe(config('core.disabled'))
        ->and($profile->approval_status)->toBe(config('member.approval_status.pending'))
        ->and($profile->approved_at)->toBeNull()
        ->and($profile->gotra)->toBeNull()
        ->and($profile->photo)->toBeNull()
        ->and($request->isRegistration())->toBeTrue()
        ->and($request->payload['profile']['gotra'])->toBe('Rajkot');

    Storage::disk('public')->assertExists($request->payload['profile']['photo']['path']);
    Mail::assertSent(CustomerEmailVerifyMail::class);
    assertMemberMail('member-registration-received');
    $this->get(route('member.directory'))->assertOk()->assertDontSee('Asha');
});

it('refuses login before verification and again while approval is awaited', function () {
    $customer = signUp()->customer;

    memberLogin()->assertSessionHas('login_reason', LoginGateResult::REASON_NOT_VERIFIED);

    verifyMemberEmail($customer)->assertSessionHas('success', trans('customer::customer.messages.email_verified_pending_approval'));
    expect((int) $customer->fresh()->status)->toBe(config('core.disabled'));

    memberLogin()->assertSessionHas('login_reason', LoginGateResult::REASON_AWAITING_APPROVAL);
    expect(Auth::guard('customer')->check())->toBeFalse()
        ->and((new Customer)->findForPassport($customer->email))->toBeNull();
});

it('lets the member log in and appear in the directory once approved', function () {
    $profile = signUp(['photo' => photoUpload()]);
    verifyMemberEmail($profile->customer);
    $request = $profile->pendingRequest();
    actingAsAdmin();

    $this->post(route('admin.member_change.approve', $request->id))
        ->assertRedirect(route('admin.member_change.index'))
        ->assertSessionHas('success');

    $profile->refresh();
    expect($profile->approved_at)->not->toBeNull()
        ->and($profile->gotra)->toBe('Rajkot')
        ->and((int) $profile->customer->status)->toBe(config('core.enabled'));
    Storage::disk('public')->assertExists($profile->photo);
    Storage::disk('public')->assertExists($profile->photo_thumb);
    Storage::disk('public')->assertMissing($request->pendingFolder().'/'.basename($profile->photo));
    assertMemberMail('member-account-approved');

    memberLogin()->assertSessionMissing('login_reason');
    expect(Auth::guard('customer')->check())->toBeTrue()
        ->and((new Customer)->findForPassport('asha.patel@example.org'))->not->toBeNull();
    $this->get(route('member.directory'))->assertSee('Asha');
});

it('needs the admin to confirm before approving an unverified email', function () {
    $profile = signUp();
    $request = $profile->pendingRequest();
    actingAsAdmin();

    $this->post(route('admin.member_change.approve', $request->id))
        ->assertSessionHas('error', trans('member::member_change.messages.email_unverified'));
    expect($request->fresh()->isPending())->toBeTrue();

    $this->post(route('admin.member_change.approve', $request->id), ['verified_override' => 1]);
    expect($request->fresh()->verified_override)->toBe(config('core.yes'))
        ->and($profile->customer->fresh()->email_verified_at)->not->toBeNull();
});

it('keeps a rejected registration out and tells the member why', function () {
    $profile = signUp();
    verifyMemberEmail($profile->customer);
    $request = $profile->pendingRequest();
    actingAsAdmin();

    $this->post(route('admin.member_change.reject', $request->id))->assertSessionHasErrors('note');
    $this->post(route('admin.member_change.reject', $request->id), ['note' => 'Not a parivar member'])
        ->assertSessionHas('success');

    expect($profile->fresh()->approval_status)->toBe(config('member.approval_status.rejected'))
        ->and((int) $profile->customer->fresh()->status)->toBe(config('core.disabled'));
    assertMemberMail('member-account-rejected');

    memberLogin()
        ->assertSessionHas('login_reason', LoginGateResult::REASON_REJECTED)
        ->assertSessionHas('error', trans('member::frontend.messages.registration_rejected', ['reason' => 'Not a parivar member']));
    $this->get(route('member.directory'))->assertDontSee('Asha');
});

it('puts an API signup into the same approval queue', function () {
    $this->postJson('/api/v1/customers/signup', [
        'first_name' => 'Asha', 'last_name' => 'Patel', 'email' => 'asha.patel@example.org', 'password' => 'Str0ng!Passw0rd',
    ])->assertOk();

    $customer = Customer::where('email', 'asha.patel@example.org')->firstOrFail();
    $profile = $customer->memberProfile;

    expect((int) $customer->status)->toBe(config('core.disabled'))
        ->and($profile->approved_at)->toBeNull()
        ->and($profile->pendingRequest()->isRegistration())->toBeTrue()
        ->and((new Customer)->findForPassport($customer->email))->toBeNull();
});

it('will not let an older screen enable a registration that was never approved', function () {
    $customer = signUp()->customer;

    expect(app(StatusChangeGuard::class)->canEnable($customer))->toBeFalse()
        ->and(app(StatusChangeGuard::class)->canEnable(Customer::factory()->create()))->toBeTrue();
});

it('keeps an account without a member profile logging in as before', function () {
    $customer = Customer::factory()->create();

    $this->post(route('customer.loginpost'), ['email' => $customer->email, 'password' => 'password']);

    expect(Auth::guard('customer')->check())->toBeTrue();
});

it('resends the verification mail without saying whether the address exists', function () {
    Customer::factory()->newSignup()->create(['email' => 'asha.patel@example.org']);
    $message = trans('member::frontend.messages.verification_resent');

    $this->post(route('member.verification.resend'), ['email' => 'asha.patel@example.org'])->assertSessionHas('success', $message);
    $this->post(route('member.verification.resend'), ['email' => 'nobody@example.org'])->assertSessionHas('success', $message);

    Mail::assertSent(CustomerEmailVerifyMail::class, 1);
});
