<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Modules\Customer\Contracts\LoginGate;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Models\Customer;
use Modules\Customer\Support\LoginGateResult;

beforeEach(fn () => useCustomerDefaults());

function loginAs(string $email, string $password = 'password')
{
    return test()->post(route('customer.loginpost'), ['email' => $email, 'password' => $password]);
}

it('logs an enabled, verified member in through the customer guard', function () {
    $customer = Customer::factory()->create();

    loginAs($customer->email)->assertRedirect(route('customer.myaccount'));

    expect(Auth::guard('customer')->check())->toBeTrue()
        ->and(Auth::guard('customer')->id())->toBe($customer->id);
    $this->followingRedirects()->get(route('customer.myaccount'))->assertOk();
});

it('records the login in the login log', function () {
    $customer = Customer::factory()->create();

    loginAs($customer->email);

    $this->assertDatabaseHas('customer_login_log', ['customer_id' => $customer->id, 'action' => 'login']);
});

it('gives the generic message for a wrong password and for an unknown email', function () {
    $customer = Customer::factory()->create();

    loginAs($customer->email, 'wrong-password')
        ->assertRedirect(route('customer.login'))
        ->assertSessionHas('error', trans('customer::customer.messages.wrong_credentials'));
    loginAs('nobody@example.org')
        ->assertSessionHas('error', trans('customer::customer.messages.wrong_credentials'));

    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('refuses a disabled member with the deactivated message', function () {
    $customer = Customer::factory()->disabled()->create();

    loginAs($customer->email)
        ->assertSessionHas('error', trans('customer::customer.messages.account_deactivated'))
        ->assertSessionHas('login_reason', LoginGateResult::REASON_DEACTIVATED);

    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('refuses an unverified signup and sends the verification mail again', function () {
    Mail::fake();
    $customer = Customer::factory()->newSignup()->create();

    loginAs($customer->email)
        ->assertSessionHas('error', trans('customer::customer.messages.not_verified'))
        ->assertSessionHas('login_reason', LoginGateResult::REASON_NOT_VERIFIED);

    Mail::assertSent(CustomerEmailVerifyMail::class);
    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('does not reveal the account state when the password is wrong', function () {
    Mail::fake();
    $customer = Customer::factory()->newSignup()->create();

    loginAs($customer->email, 'wrong-password')
        ->assertSessionHas('error', trans('customer::customer.messages.wrong_credentials'));

    Mail::assertNothingSent();
});

it('honours a replaced login gate such as the approval gate', function () {
    $customer = Customer::factory()->create();
    app()->instance(LoginGate::class, new class implements LoginGate
    {
        public function check(Customer $customer): LoginGateResult
        {
            return LoginGateResult::denied(LoginGateResult::REASON_AWAITING_APPROVAL);
        }

        public function allows(Customer $customer): bool
        {
            return false;
        }
    });

    loginAs($customer->email)
        ->assertSessionHas('error', trans('customer::customer.messages.awaiting_approval'))
        ->assertSessionHas('login_reason', LoginGateResult::REASON_AWAITING_APPROVAL);

    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('locks the login after five failed attempts', function () {
    $customer = Customer::factory()->create();

    foreach (range(1, 5) as $i) {
        loginAs($customer->email, 'wrong-password')
            ->assertSessionHas('error', trans('customer::customer.messages.wrong_credentials'));
    }

    $response = loginAs($customer->email);
    expect(session('error'))->toContain('Too many login attempts');
    expect(Auth::guard('customer')->check())->toBeFalse();
});

it('redirects a guest from My Account to the login page', function () {
    $this->get(route('customer.myaccount'))->assertRedirect(route('customer.login'));
});

it('renders the login page with a form that posts to the login route', function () {
    $this->get(route('customer.login'))
        ->assertOk()
        ->assertSee('action="'.route('customer.loginpost').'"', false);
});

it('refuses a soft-deleted member with its own message', function () {
    $customer = Customer::factory()->create();
    $customer->delete();

    loginAs($customer->email)
        ->assertSessionHas('error', trans('customer::customer.messages.soft_delete_email_msg'));
});
