<?php

use Illuminate\Support\Facades\Log;
use Modules\Mail\Models\MailTemplate;
use Modules\Mail\Support\TemplatedMail;

function templateWith(string $body, string $subject = 'Hello'): MailTemplate
{
    return new MailTemplate(['slug' => 'x', 'name' => 'x', 'subject' => $subject, 'body' => $body, 'status' => 1]);
}

it('replaces supplied keys', function () {
    $template = templateWith('<p>Hi ##name##</p>', 'For ##name##')->setMailParams(['name' => 'Asha']);

    expect($template->getContent())->toBe('<p>Hi Asha</p>')->and($template->getSubject())->toBe('For Asha');
});

it('shows a dash for an unknown or empty key but keeps a real zero', function () {
    $template = templateWith('A=##a## B=##b## C=##c##')->setMailParams(['a' => '', 'c' => 0]);

    expect($template->getContent())->toBe('A=- B=- C=0');
});

it('turns the global placeholders into the app url and name', function () {
    config(['app.name' => 'Trust Site']);

    $content = templateWith('##base_url## ##app_name##')->setMailParams(['x' => 'y'])->getContent();

    expect($content)->toBe(rtrim(url('/'), '/').' Trust Site');
});

it('does not fail when the params array is empty-looking and still throws a clear error', function () {
    expect(fn () => templateWith('x')->setMailParams([]))->toThrow(Exception::class, 'mail params should not be empty.');
});

it('escapes visitor-supplied values in the body but not in the subject', function () {
    $template = templateWith('<p>##question##</p>', 'Re: ##question##');
    MailTemplate::create(['slug' => 'escape-test', 'name' => 'e', 'subject' => 'Re: ##question##', 'body' => '<p>##question##</p>', 'status' => 1]);

    $mail = TemplatedMail::resolve('escape-test', ['question' => "<script>alert(1)</script>\nsecond & line"]);

    expect($mail['body'])->not->toContain('<script>')
        ->and($mail['body'])->toContain('&lt;script&gt;')->toContain('<br />')->toContain('&amp;')
        ->and($mail['subject'])->not->toContain("\n")->toContain('second & line');
});

it('decodes entities saved by the editor before filling values in', function () {
    MailTemplate::create(['slug' => 'decode-test', 'name' => 'd', 'subject' => 's', 'body' => '&lt;p&gt;Hi ##name##&lt;/p&gt;', 'status' => 1]);

    $mail = TemplatedMail::resolve('decode-test', ['name' => 'A<b>']);

    expect($mail['body'])->toBe('<html><p>Hi A&lt;b&gt;</p></html>');
});

it('uses the built-in default and logs a warning when the template is missing, disabled or blank', function (?array $row) {
    Log::spy();
    if ($row) {
        MailTemplate::create(['slug' => 'contact-us-inquiry', 'name' => 'c', 'subject' => 's', 'body' => 'b', 'status' => 1, ...$row]);
    }

    $mail = TemplatedMail::resolve('contact-us-inquiry', ['name' => 'Asha', 'email' => 'a@example.org', 'phone' => '9876543210', 'question' => 'Hello there']);

    expect($mail['usedFallback'])->toBeTrue()
        ->and($mail['body'])->toContain('Asha')->toContain('Hello there')
        ->and($mail['subject'])->not->toBe('');
    Log::shouldHaveReceived('warning')->once();
})->with([
    'no row' => [null],
    'disabled' => [['status' => 2]],
    'blank body' => [['body' => '<p> &nbsp; </p>']],
]);

it('refuses a slug that has no default and no row', function () {
    TemplatedMail::resolve('no-such-template', ['a' => 'b']);
})->throws(InvalidArgumentException::class);
