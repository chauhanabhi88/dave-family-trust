<?php

use Illuminate\Support\Facades\Hash;
use Modules\Role\Models\Role;
use Modules\User\Models\User;

beforeEach(function () {
    $this->admin = actingAsAdmin();
});

function newAdminPayload(string $password): array
{
    return [
        'user' => ['name' => 'Ramesh', 'email' => 'ramesh@example.test', 'role_id' => Role::where('slug', 'master_admin')->value('id'), 'status' => 1],
        'password' => $password,
        'password_confirmation' => $password,
    ];
}

it('requires ten characters with mixed case, a number and a symbol for a new admin', function (string $password) {
    $this->post(route('admin.user.store'), newAdminPayload($password))->assertSessionHasErrors('password');

    expect(User::where('email', 'ramesh@example.test')->exists())->toBeFalse();
})->with(['nine characters' => 'Aa1!aaaaa', 'no number' => 'Aaaaaaaaaa!', 'no capital' => 'aaaaaaaa1!']);

it('accepts a strong password', function () {
    $this->post(route('admin.user.store'), newAdminPayload('Str0ng!Passw0rd'))->assertSessionHasNoErrors();

    expect(Hash::check('Str0ng!Passw0rd', User::where('email', 'ramesh@example.test')->value('password')))->toBeTrue();
});

it('applies the same length when a password is changed', function () {
    $payload = ['user' => ['name' => 'Me', 'email' => $this->admin->email], 'password' => 'Aa1!aaaaa', 'password_confirmation' => 'Aa1!aaaaa'];

    $this->put(route('admin.user.updateProfile', $this->admin->id), $payload)->assertSessionHasErrors('password');
});

it('leaves an existing shorter password working', function () {
    $old = User::factory()->withRole(['admin.dashboard.index'], 'old')->create(['password' => Hash::make('short1')]);
    auth()->logout();

    $this->post(route('backend_post_login'), ['email' => $old->email, 'password' => 'short1'])->assertRedirect(route('admin.dashboard.index'));
});
