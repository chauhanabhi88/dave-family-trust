<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Modules\User\Models\User;

function postAdminLogin(string $email, string $password)
{
    return test()->post(route('backend_post_login'), ['email' => $email, 'password' => $password]);
}

beforeEach(function () {
    $this->admin = User::factory()->withRole(['admin.dashboard.index'], 'admin')->create(['password' => Hash::make('Sup3r!Secret')]);
});

it('signs in with the right password and out again', function () {
    postAdminLogin($this->admin->email, 'Sup3r!Secret')->assertRedirect(route('admin.dashboard.index'));
    expect(Auth::id())->toBe($this->admin->id);

    $this->get(route('backend_logout'))->assertRedirect(route('backend_login'));
    expect(Auth::check())->toBeFalse();
});

it('refuses a wrong password and a disabled account', function () {
    postAdminLogin($this->admin->email, 'wrong')->assertSessionHasErrors('email');

    $this->admin->forceFill(['status' => config('core.disabled')])->save();
    postAdminLogin($this->admin->email, 'Sup3r!Secret')->assertSessionHasErrors('email');

    expect(Auth::check())->toBeFalse();
});

it('locks out after too many wrong passwords', function () {
    foreach (range(1, (int) config('user.login_throttle.max_attempts')) as $attempt) {
        postAdminLogin($this->admin->email, 'wrong');
    }

    postAdminLogin($this->admin->email, 'Sup3r!Secret')->assertSessionHasErrors('email');
    expect(Auth::check())->toBeFalse();
});
