<?php

use Modules\Mail\Database\Seeders\TrustMailTemplateSeeder;
use Modules\Mail\Models\MailTemplate;

beforeEach(function () {
    actingAsAdmin();
    (new TrustMailTemplateSeeder)->run();
});

it('lists the seeded templates in the admin grid', function () {
    $this->get(route('admin.mail.index', updateUrlParams()))->assertOk();

    $grid = $this->post(route('admin.mail.filters', updateUrlParams()), [])->assertOk()->json('content.html');

    expect($grid)->toContain('/backend/mail/edit/')->toContain('Preview');
});

it('shows which placeholders a template can use on its edit page', function () {
    $template = MailTemplate::where('slug', 'member-account-approved')->first();

    $this->get(route('admin.mail.edit', updateUrlParams([$template->id])))
        ->assertOk()
        ->assertSee('##member_name##', false)
        ->assertSee('##login_url##', false)
        ->assertSee('##profile_url##', false)
        ->assertSee('##base_url##', false);
});

it('previews a seeded template', function () {
    $template = MailTemplate::where('slug', 'member-account-approved')->first();

    $this->get(route('admin.mail.preview', updateUrlParams([$template->id])))
        ->assertOk()
        ->assertSee('Your membership is approved');
});
