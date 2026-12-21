<?php

use Modules\Role\Database\Seeders\TrustRolesSeeder;
use Modules\Role\Models\Role;
use Modules\Role\Repositories\RoleRepository;

function permissionsOf(string $slug): array
{
    return json_decode((string) Role::where('slug', $slug)->value('permissions'), true);
}

it('adds the Trust permissions to the existing admin role without taking any away', function () {
    Role::create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => json_encode(['admin.module.index', 'custom.key'])]);
    $master = Role::create(['slug' => 'master_admin', 'name' => 'Master Admin', 'permissions' => json_encode(['admin.cron.index'])]);
    $before = $master->fresh()->getAttributes();

    $this->seed(TrustRolesSeeder::class);

    expect(permissionsOf('admin'))->toContain('admin.module.index', 'custom.key', 'admin.donation.verify', 'admin.important_date.index', 'admin.settings.save')
        ->not->toContain('admin.cron.create')
        ->and(Role::where('slug', 'admin')->value('name'))->toBe('Trust Admin')
        ->and($master->fresh()->getAttributes())->toBe($before);
});

it('creates the Committee Editor with content screens only', function () {
    $this->seed(TrustRolesSeeder::class);

    $keys = permissionsOf('committee_editor');

    expect($keys)->toContain('admin.page.edit', 'admin.student_corner.create', 'admin.contact.view', 'admin.user.editProfile')
        ->and(collect($keys)->filter(fn ($key) => preg_match('/^admin\.(donation|donor_story|advertisement|member|member_change|settings|role|mail)\./', $key))->all())->toBe([])
        ->and($keys)->not->toContain('admin.page.create', 'admin.page.delete', 'admin.user.index', 'admin.contact.delete');
});

it('only grants permissions that a module declares', function () {
    $this->seed(TrustRolesSeeder::class);

    $declared = collect(app(RoleRepository::class)->getModulePermissions())
        ->flatMap(fn (array $groups) => collect($groups)->flatMap(fn (array $keys) => array_keys($keys)));

    expect(collect(permissionsOf('admin'))->diff($declared)->all())->toBe([])
        ->and(collect(permissionsOf('admin'))->filter(fn ($key) => str_starts_with($key, 'admin.blog'))->all())->toBe([]);
});

it('keeps hand-made changes and adds nothing twice on a second run', function () {
    $this->seed(TrustRolesSeeder::class);

    $editor = Role::where('slug', 'committee_editor')->first();
    $editor->update(['name' => 'Editors', 'permissions' => json_encode([...permissionsOf('committee_editor'), 'admin.advertisement.index'])]);
    $expected = permissionsOf('committee_editor');

    $this->seed(TrustRolesSeeder::class);

    expect(permissionsOf('committee_editor'))->toEqualCanonicalizing($expected)
        ->and($editor->fresh()->name)->toBe('Editors')
        ->and(Role::where('slug', 'committee_editor')->count())->toBe(1);
});
