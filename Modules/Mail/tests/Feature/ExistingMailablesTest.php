<?php

use Illuminate\Support\Facades\Log;
use Modules\Contact\Emails\ContactMail;
use Modules\Contact\Models\Contact;
use Modules\Customer\Emails\CustomerEmailVerifyMail;
use Modules\Customer\Emails\CustomerRegistrationAdminMail;
use Modules\Customer\Emails\ResetPasswordMail;
use Modules\Customer\Models\Customer;
use Modules\Mail\Database\Seeders\TrustMailTemplateSeeder;
use Modules\Mail\Models\MailTemplate;
use Modules\User\Emails\CustomResetPasswordMail;

beforeEach(function () {
    setModuleSettings('mail', ['recipient_admin_email' => 'trust@example.org', 'sender_email' => 'noreply@example.org', 'sender_name' => 'The Trust']);
});

function contactRow(): Contact
{
    return new Contact(['name' => 'Asha', 'email' => 'asha@example.org', 'contact_number' => '9876543210', 'content' => 'Please call me <b>today</b>']);
}

it('renders every existing mailable with seeded templates', function () {
    (new TrustMailTemplateSeeder)->run();
    $customer = Customer::factory()->newSignup()->create(['first_name' => 'Asha', 'last_name' => 'Patel', 'email' => 'asha@example.org']);

    $verify = (new CustomerEmailVerifyMail($customer))->render();
    expect($verify)->toContain('Asha Patel')->toContain('/verify/')->not->toContain('##');

    $admin = (new CustomerRegistrationAdminMail($customer))->render();
    expect($admin)->toContain('Asha Patel')->toContain('asha@example.org')
        ->toContain(route('admin.customer.edit', updateUrlParams([$customer->id])))->not->toContain('##');

    $contact = (new ContactMail(contactRow()))->render();
    expect($contact)->toContain('9876543210')->toContain('Please call me')->not->toContain('<b>today</b>')->not->toContain('##');
});

it('sends to, from and with the subject of the template', function () {
    (new TrustMailTemplateSeeder)->run();
    MailTemplate::where('slug', 'contact-us-inquiry')->update(['subject' => 'Edited enquiry subject', 'cc' => 'cc1@example.org, cc2@example.org']);

    $mailable = (new ContactMail(contactRow()))->build();

    expect($mailable->subject)->toBe('Edited enquiry subject')
        ->and($mailable->hasTo('trust@example.org'))->toBeTrue()
        ->and($mailable->hasFrom('noreply@example.org'))->toBeTrue()
        ->and($mailable->hasCc('cc2@example.org'))->toBeTrue();
});

it('never sends an empty body when the templates are missing', function () {
    Log::spy();
    $customer = Customer::factory()->newSignup()->create(['first_name' => 'Asha', 'last_name' => 'Patel']);

    foreach ([
        (new CustomerEmailVerifyMail($customer))->render(),
        (new CustomerRegistrationAdminMail($customer))->render(),
        (new ContactMail(contactRow()))->render(),
    ] as $html) {
        expect(trim(strip_tags($html)))->not->toBe('');
    }
    Log::shouldHaveReceived('warning')->times(3);
});

it('builds the member reset-password email with a working link', function () {
    (new TrustMailTemplateSeeder)->run();
    $customer = Customer::factory()->create(['email' => 'asha@example.org']);

    $message = (new ResetPasswordMail('tok-123'))->toMail($customer);
    $html = (string) view($message->view, $message->viewData)->render();

    expect($message->subject)->toBe('Reset your password')
        ->and($html)->toContain('tok-123')->toContain('asha@example.org')->not->toContain('##');
});

it('builds the admin reset-password email, with and without a stored template', function () {
    $admin = actingAsAdmin();

    $withDefault = (new CustomResetPasswordMail('tok-456'))->toMail($admin);
    expect(trim(strip_tags((string) view($withDefault->view, $withDefault->viewData)->render())))->not->toBe('');

    (new TrustMailTemplateSeeder)->run();
    $seeded = (new CustomResetPasswordMail('tok-456'))->toMail($admin);
    expect($seeded->subject)->toBe('Reset your admin password')
        ->and((string) view($seeded->view, $seeded->viewData)->render())->toContain('tok-456');
});

it('records a sent mail in the mail log', function () {
    (new TrustMailTemplateSeeder)->run();
    config(['mail.enable_mail_log' => 1]);

    config(['mail.default' => 'array']);

    Mail::send(new ContactMail(contactRow()));

    $this->assertDatabaseHas('mail_log', ['to_email' => 'trust@example.org', 'from_email' => 'noreply@example.org']);
});
