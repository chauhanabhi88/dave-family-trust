<?php

use Illuminate\Support\Facades\Hash;
use Modules\Role\Models\Role;
use Modules\User\Models\User;

beforeEach(function () {
    $this->master = User::factory()->withRole(['admin.dashboard.index'], 'master_admin')->create(['name' => 'The Master']);
    $this->masterRole = $this->master->role;

    $this->trustAdmin = actingAsAdmin([
        'admin.user.index', 'admin.user.filters', 'admin.user.create', 'admin.user.edit', 'admin.user.delete', 'admin.user.mass_delete',
        'admin.deleted_user.delete', 'admin.deleted_user.mass_delete', 'admin.deleted_user.restore', 'admin.deleted_user.mass_restore',
        'admin.role.index', 'admin.role.edit', 'admin.role.delete',
    ]);
    $this->other = User::factory()->withRole([], 'editor')->create();
});

function refused($response): void
{
    $response->assertRedirect()->assertSessionHas('error', trans('user::user.messages.master_admin_protected'));
}

it('will not open or change a master admin account', function () {
    $password = $this->master->password;

    refused($this->get(route('admin.user.edit', $this->master->id)));
    refused($this->put(route('admin.user.update', $this->master->id), [
        'user' => ['name' => 'Taken', 'email' => $this->master->email],
        'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
    ]));

    expect($this->master->fresh()->name)->toBe('The Master')->and($this->master->fresh()->password)->toBe($password);
});

it('is not fooled by an id posted beside another in the address', function () {
    refused($this->put(route('admin.user.update', $this->other->id), [
        'id' => $this->master->id, 'user' => ['name' => 'Taken', 'email' => 'taken@example.test'],
    ]));

    expect($this->master->fresh()->name)->toBe('The Master');
});

it('will not give anyone the master admin role, itself included', function () {
    refused($this->put(route('admin.user.update', $this->trustAdmin->id), [
        'user' => ['name' => 'Me', 'email' => $this->trustAdmin->email, 'role_id' => $this->masterRole->id],
    ]));
    refused($this->post(route('admin.user.store'), [
        'user' => ['name' => 'New', 'email' => 'new@example.test', 'role_id' => $this->masterRole->id],
        'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
    ]));

    expect($this->trustAdmin->fresh()->role_id)->not->toBe($this->masterRole->id)
        ->and(User::where('email', 'new@example.test')->exists())->toBeFalse();
});

it('will not switch off or delete a master admin, singly or in bulk', function () {
    $this->post(route('admin.user.update_status'), ['id' => $this->master->id, 'status' => 2], ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertJson(['type' => 'error']);
    refused($this->delete(route('admin.user.delete', $this->master->id)));
    refused($this->delete(route('admin.user.mass_delete'), ['idsToDelete' => $this->other->id.','.$this->master->id]));

    expect($this->master->fresh()->trashed())->toBeFalse()
        ->and((int) $this->master->fresh()->status)->toBe(1)
        ->and($this->other->fresh()->trashed())->toBeFalse();
});

it('leaves master admins out of a select-all delete', function () {
    $this->delete(route('admin.user.mass_delete'), ['selectAll' => 'on'])->assertRedirect();

    expect($this->master->fresh()->trashed())->toBeFalse()
        ->and(User::withTrashed()->find($this->other->id)->trashed())->toBeTrue();
});

it('will not restore or erase a deleted master admin', function () {
    $this->master->delete();

    refused($this->post(route('admin.deleted_user.restore', encrypt_It($this->master->id))));
    refused($this->delete(route('admin.deleted_user.delete', $this->master->id)));
    refused($this->post(route('admin.deleted_user.mass_restore'), ['restoreIdToDelete' => (string) $this->master->id]));
    $this->delete(route('admin.deleted_user.mass_delete'), ['selectAll' => 'on']);

    expect(User::withTrashed()->find($this->master->id)?->trashed())->toBeTrue();
});

it('will not change the master admin role', function () {
    refused($this->get(route('admin.role.edit', $this->masterRole->id)));
    refused($this->put(route('admin.role.update', $this->masterRole->id), [
        'role' => ['name' => 'Weakened', 'slug' => 'master_admin'], 'permissions' => [],
    ]));

    expect(Role::find($this->masterRole->id)->name)->not->toBe('Weakened');
});

it('still lets a Trust Admin manage everyone else', function () {
    $this->put(route('admin.user.update', $this->other->id), [
        'user' => ['name' => 'Renamed', 'email' => $this->other->email],
        'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
    ])->assertSessionHasNoErrors();

    expect($this->other->fresh()->name)->toBe('Renamed')
        ->and(Hash::check('Str0ng!Passw0rd', $this->other->fresh()->password))->toBeTrue();
});

it('lets a master admin do all of it', function () {
    $this->actingAs(User::factory()->create(['role_id' => $this->masterRole->id]));
    $this->master->role->update(['permissions' => json_encode(['admin.user.edit', 'admin.role.edit'])]);

    $this->put(route('admin.user.update', $this->master->id), ['user' => ['name' => 'Still Master', 'email' => $this->master->email]]);

    expect($this->master->fresh()->name)->toBe('Still Master');
});

it('protects the master admin over the admin API as well', function () {
    // The token guard needs OAuth keys; who is signed in is all that matters here.
    config(['auth.guards.users.driver' => 'session']);
    $this->actingAs($this->trustAdmin, 'users');

    $this->postJson(route('api.user.update', $this->master->id), ['user' => ['name' => 'Taken', 'email' => $this->master->email]])
        ->assertForbidden();
    $this->deleteJson(route('api.user.delete', $this->master->id))->assertForbidden();

    expect($this->master->fresh()->name)->toBe('The Master')->and($this->master->fresh()->trashed())->toBeFalse();
});
