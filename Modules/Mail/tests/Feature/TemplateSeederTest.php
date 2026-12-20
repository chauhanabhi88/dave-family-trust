<?php

use Illuminate\Support\Facades\DB;
use Modules\Mail\Database\Seeders\MailDatabaseSeeder;
use Modules\Mail\Database\Seeders\TrustMailTemplateResetSeeder;
use Modules\Mail\Database\Seeders\TrustMailTemplateSeeder;
use Modules\Mail\Models\MailTemplate;
use Modules\Mail\Support\TrustMailTemplates;

it('seeds every template slug the plan lists, enabled', function () {
    (new TrustMailTemplateSeeder)->run();

    foreach (array_keys(config('mail.template_placeholders')) as $slug) {
        $row = MailTemplate::where('slug', $slug)->first();
        expect($row)->not->toBeNull("missing {$slug}")
            ->and((int) $row->status)->toBe(config('core.enabled'))
            ->and(trim(strip_tags($row->body)))->not->toBe('')
            ->and($row->subject)->not->toBe('');
    }
    expect(MailTemplate::count())->toBe(count(TrustMailTemplates::slugs()))
        ->and(TrustMailTemplates::slugs())->toEqualCanonicalizing(array_keys(config('mail.template_placeholders')));
});

it('keeps the existing slugs unchanged', function () {
    expect(TrustMailTemplates::slugs())->toContain(
        'customer-register-verify-email',
        'admin-notification-customer-registartion',
        'customer-reset-password',
        'admin-reset-password',
        'contact-us-inquiry'
    );
});

it('changes nothing when run a second time', function () {
    (new MailDatabaseSeeder)->run();
    $before = DB::table('mail_templates')->orderBy('id')->get()->toArray();

    (new MailDatabaseSeeder)->run();

    expect(DB::table('mail_templates')->orderBy('id')->get()->toArray())->toEqual($before);
});

it('does not overwrite a template the Trust has edited', function () {
    (new TrustMailTemplateSeeder)->run();
    MailTemplate::where('slug', 'contact-us-inquiry')->update(['subject' => 'Edited by the Trust', 'status' => 2]);

    (new TrustMailTemplateSeeder)->run();

    $row = MailTemplate::where('slug', 'contact-us-inquiry')->first();
    expect($row->subject)->toBe('Edited by the Trust')->and((int) $row->status)->toBe(2);
});

it('restores the defaults with the reset seeder', function () {
    (new TrustMailTemplateSeeder)->run();
    MailTemplate::where('slug', 'contact-us-inquiry')->update(['subject' => 'Edited by the Trust']);

    (new TrustMailTemplateResetSeeder)->run();

    expect(MailTemplate::where('slug', 'contact-us-inquiry')->value('subject'))
        ->toBe(TrustMailTemplates::definition('contact-us-inquiry')['subject']);
});

it('only uses placeholders that are declared for the template', function () {
    $globals = config('mail.global_placeholders');

    foreach (TrustMailTemplates::all() as $slug => $template) {
        preg_match_all('/##([A-Za-z0-9_]+)##/', $template['subject'].$template['body'], $found);
        $allowed = array_merge(config("mail.template_placeholders.{$slug}"), $globals);

        expect(array_diff(array_unique($found[1]), $allowed))->toBe([], "undeclared placeholder in {$slug}");
    }
});

it('seeds the templates through the module seed command', function () {
    $this->artisan('module:seed', ['module' => 'Mail'])->assertSuccessful();

    expect(MailTemplate::count())->toBe(count(TrustMailTemplates::slugs()));
});
