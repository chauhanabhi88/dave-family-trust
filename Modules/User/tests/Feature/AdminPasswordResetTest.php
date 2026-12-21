<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Modules\Mail\Database\Seeders\TrustMailTemplateSeeder;
use Modules\User\Emails\CustomResetPasswordMail;
use Modules\User\Models\User;

beforeEach(function () {
    $this->seed(TrustMailTemplateSeeder::class);
    $this->admin = User::factory()->withRole(['admin.dashboard.index'], 'admin')->create();
});

it('emails a reset link with a body', function () {
    Notification::fake();

    $this->post(route('reset.post'), ['email' => $this->admin->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($this->admin, CustomResetPasswordMail::class, function (CustomResetPasswordMail $notification) {
        $body = $notification->toMail($this->admin)->viewData['body'];

        return str_contains($body, 'Choose a new password') && str_contains($body, $notification->token);
    });
});

it('sets the new password from the link, holding it to the same rules', function () {
    $token = Password::broker()->createToken($this->admin);
    $form = fn (string $password) => ['token' => $token, 'email' => $this->admin->email, 'password' => $password, 'password_confirmation' => $password];

    $this->post(route('reset.complete.post'), $form('Aa1!aaaaa'))->assertSessionHasErrors('password');
    $this->post(route('reset.complete.post'), $form('Str0ng!Passw0rd'))->assertSessionHasNoErrors();

    expect(Hash::check('Str0ng!Passw0rd', $this->admin->fresh()->password))->toBeTrue();
});
