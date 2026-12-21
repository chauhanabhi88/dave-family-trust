<?php

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Modules\Mail\Models\MailLog;

beforeEach(fn () => config(['mail.default' => 'array', 'mail.enable_mail_log' => true]));

it('logs an email with an attachment', function () {
    Mail::html('<p>Your receipt</p>', function (Message $message) {
        $message->to('donor@example.com')->subject('Receipt')->attachData('%PDF-1.4', 'receipt.pdf');
    });

    expect(MailLog::sole()->body)->toContain('Your receipt')->and(MailLog::sole()->to_email)->toBe('donor@example.com');
});

it('logs a plain text email', function () {
    Mail::raw('Just text', fn (Message $message) => $message->to('a@example.com')->subject('Hello'));

    expect(MailLog::sole()->body)->toBe('Just text');
});
