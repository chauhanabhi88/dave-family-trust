<?php

use Illuminate\Support\Facades\Mail;
use Modules\Core\Services\SimpleCaptcha;
use Modules\Customer\Contracts\RegistrationExtension;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Emails\CustomerRegistrationAdminMail;
use Modules\Customer\Models\Customer;
use Modules\Customer\Support\NullRegistrationExtension;

function registerPayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Asha',
        'last_name' => 'Patel',
        'email' => 'asha.patel@example.org',
        'contact_number' => '9876543210',
        'password' => 'Str0ng!Passw0rd',
        'password_confirmation' => 'Str0ng!Passw0rd',
        'website_url' => '',
        'form_ts' => encrypt(now()->subSeconds(10)->getTimestamp()),
    ], $overrides);
}

beforeEach(function () {
    useCustomerDefaults();
    Mail::fake();
    setModuleSettings('customer', ['email_verification' => 1, 'min_password_length' => 8, 'max_password_length' => 64]);
});

it('renders the registration page with a form that posts to the signup route', function () {
    $this->get(route('customer.signup'))
        ->assertOk()
        ->assertSee('action="'.route('customer.signuppost').'"', false)
        ->assertSee('name="website_url"', false);
});

it('creates a new signup with the status the extension asks for and sends the mails', function () {
    $this->post(route('customer.signuppost'), registerPayload())
        ->assertRedirect(route('customer.login'))
        ->assertSessionHas('success', trans('customer::customer.messages.registration_submitted'));

    $customer = Customer::where('email', 'asha.patel@example.org')->firstOrFail();

    expect((int) $customer->status)->toBe(config('core.disabled'))
        ->and((int) $customer->is_new)->toBe(config('customer.is_new.yes'))
        ->and($customer->email_verified_at)->toBeNull()
        ->and(Hash::check('Str0ng!Passw0rd', $customer->password))->toBeTrue();
    Mail::assertSent(CustomerEmailVerifyMail::class);
    Mail::assertSent(CustomerRegistrationAdminMail::class);
});

it('enables the account at once and sends no verification mail when verification is off', function () {
    setModuleSettings('customer', ['email_verification' => 2]);

    $this->post(route('customer.signuppost'), registerPayload())->assertRedirect(route('customer.login'));

    $customer = Customer::where('email', 'asha.patel@example.org')->firstOrFail();
    expect((int) $customer->status)->toBe(config('core.enabled'))
        ->and((int) $customer->is_new)->toBe(config('customer.is_new.no'));
    Mail::assertNotSent(CustomerEmailVerifyMail::class);
    Mail::assertSent(CustomerRegistrationAdminMail::class);
});

it('lets another module change the starting status and see the registration', function () {
    $seen = [];
    app()->instance(RegistrationExtension::class, new class($seen) extends NullRegistrationExtension
    {
        public function __construct(public array &$seen) {}

        public function rules(): array
        {
            return ['city' => ['required', 'string']];
        }

        public function afterRegister(Customer $customer, array $validated): void
        {
            $this->seen[] = [$customer->email, $validated['city']];
        }
    });

    $this->post(route('customer.signuppost'), registerPayload())->assertSessionHasErrors('city');
    expect(Customer::count())->toBe(0);

    $this->post(route('customer.signuppost'), registerPayload(['city' => 'Surat']))->assertRedirect(route('customer.login'));
    expect($seen)->toBe([['asha.patel@example.org', 'Surat']]);
});

it('rejects a duplicate email', function () {
    Customer::factory()->create(['email' => 'asha.patel@example.org']);

    $this->post(route('customer.signuppost'), registerPayload())->assertSessionHasErrors('email');
    expect(Customer::count())->toBe(1);
});

it('refuses to register an email that belongs to a soft-deleted member', function () {
    Customer::factory()->create(['email' => 'asha.patel@example.org'])->delete();

    $this->post(route('customer.signuppost'), registerPayload())
        ->assertRedirect(route('customer.signup'))
        ->assertSessionHas('error', trans('customer::customer.messages.soft_delete_email_msg'));
    expect(Customer::count())->toBe(0);
});

it('accepts mobile numbers with a country code and spaces', function (string $mobile) {
    $this->post(route('customer.signuppost'), registerPayload(['contact_number' => $mobile]))
        ->assertSessionHasNoErrors();
})->with(['+91 98765 43210', '98765-43210', '9876543210']);

it('rejects bad mobile numbers', function (string $mobile) {
    $this->post(route('customer.signuppost'), registerPayload(['contact_number' => $mobile]))
        ->assertSessionHasErrors('contact_number');
})->with(['12345', 'abcdefghij', '98765 43210 98765 43210']);

it('enforces the password rules', function (string $password) {
    $this->post(route('customer.signuppost'), registerPayload(['password' => $password, 'password_confirmation' => $password]))
        ->assertSessionHasErrors('password');
})->with(['Sh0rt!A', 'alllowercase1!x', 'ALLUPPERCASE1!X', 'NoDigitsHere!!', 'NoSpecial12345']);

it('blocks a filled honeypot and a post that came too fast', function () {
    $this->post(route('customer.signuppost'), registerPayload(['website_url' => 'http://spam.test']))
        ->assertSessionHasErrors('website_url');
    $this->post(route('customer.signuppost'), registerPayload(['form_ts' => encrypt(now()->getTimestamp())]))
        ->assertSessionHasErrors('website_url');

    expect(Customer::count())->toBe(0);
});

it('requires the captcha answer when the captcha is on', function () {
    setModuleSettings('core', ['captcha_enabled' => config('core.enabled')]);

    $this->post(route('customer.signuppost'), registerPayload())->assertSessionHasErrors('captcha');
    expect(Customer::count())->toBe(0);

    app(SimpleCaptcha::class)->issue('register', '9');
    $this->post(route('customer.signuppost'), registerPayload(['captcha' => '9']))->assertSessionHasNoErrors();
    expect(Customer::count())->toBe(1);
});

it('throttles the signup form', function () {
    foreach (range(1, 5) as $i) {
        $this->post(route('customer.signuppost'), registerPayload(['email' => "user{$i}@example.org"]));
    }

    $this->post(route('customer.signuppost'), registerPayload(['email' => 'user6@example.org']))->assertStatus(429);
});

it('keeps the registration when sending mail fails', function () {
    Mail::shouldReceive('send')->andThrow(new RuntimeException('smtp down'));

    $this->post(route('customer.signuppost'), registerPayload())->assertRedirect(route('customer.login'));

    expect(Customer::where('email', 'asha.patel@example.org')->exists())->toBeTrue();
});
