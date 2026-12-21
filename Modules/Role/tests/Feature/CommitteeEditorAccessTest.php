<?php

use Modules\Role\Database\Seeders\TrustRolesSeeder;
use Modules\Role\Models\Role;
use Modules\User\Models\User;

beforeEach(function () {
    $this->seed(TrustRolesSeeder::class);
    $this->actingAs(User::factory()->create(['role_id' => Role::where('slug', 'committee_editor')->value('id')]));
});

it('refuses the screens a committee editor has no part in', function (string $route) {
    $this->get(route($route))->assertForbidden();
})->with([
    'admin.donation.index', 'admin.donor_story.index', 'admin.advertisement.index', 'admin.member.index',
    'admin.member_change.index', 'admin.settings.index', 'admin.role.index', 'admin.user.index', 'admin.page.create',
    'admin.donation.integrity',
]);

it('refuses a committee editor verifying a donation', function () {
    $this->post(route('admin.donation.verify', 1), ['upi_reference' => '412345678901'])->assertForbidden();
});

it('opens the content screens', function (string $route) {
    $this->get(route($route))->assertOk();
})->with([
    'admin.dashboard.index', 'admin.committee.index', 'admin.gallery_album.index', 'admin.important_date.index',
    'admin.student_corner.index', 'admin.page.index', 'admin.contact.index', 'admin.user.editProfile',
]);
