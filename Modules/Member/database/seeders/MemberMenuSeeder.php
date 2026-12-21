<?php

namespace Modules\Member\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Menu\Models\Menu;
use Modules\Role\Models\Role;

/**
 * Puts the member screens inside the existing sidebar group for member accounts, so there is one
 * place for members rather than two. The legacy "Member List" and "Add Member" rows are disabled
 * (not deleted) the first time, because the new screens replace them; a re-run leaves whatever the
 * Trust has set in the menu editor alone.
 *
 * The master_admin and admin roles receive the Member permissions. Keys are only ever added.
 */
class MemberMenuSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    protected array $roles = ['master_admin', 'admin'];

    /**
     * @var array<string, array{0: string, 1: int, 2: string}>
     */
    protected array $leaves = [
        'admin.member.index' => ['All Members', 0, 'fas fa-users'],
        'admin.member_change.index' => ['Approval Queue', 1, 'fas fa-user-check'],
        'admin.member.import' => ['Import Members', 2, 'fas fa-file-import'],
    ];

    public function run(): void
    {
        $parentId = Menu::where('link', 'admin.customer.index')->value('parent_id');
        $group = $parentId ? Menu::find($parentId) : null;

        $group ??= Menu::firstOrCreate(
            ['label' => 'Members', 'parent_id' => 0],
            ['link' => null, 'link_target' => 2, 'icon' => 'fas fa-users', 'is_system' => 2, 'sort_order' => 2, 'status' => config('core.enabled')]
        );

        $firstRun = ! Menu::where('link', 'admin.member.index')->exists();

        foreach ($this->leaves as $link => [$label, $order, $icon]) {
            Menu::firstOrCreate(['link' => $link], [
                'label' => $label, 'parent_id' => $group->id, 'link_target' => 2, 'icon' => $icon,
                'is_system' => 2, 'sort_order' => $order, 'status' => config('core.enabled'),
            ]);
        }

        if ($firstRun) {
            Menu::whereIn('link', ['admin.customer.index', 'admin.customer.create'])
                ->update(['status' => config('core.disabled')]);

            if ($group->label === 'Member Accounts') {
                $group->update(['label' => 'Members']);
            }
        }

        $this->grantPermissions();
    }

    protected function grantPermissions(): void
    {
        $keys = array_merge(...array_values(array_map('array_keys', require __DIR__.'/../../config/permissions.php')));

        foreach (Role::whereIn('slug', $this->roles)->get() as $role) {
            $current = json_decode((string) $role->permissions, true) ?: [];
            $wanted = array_values(array_unique(array_merge($current, $keys)));

            if (count($wanted) !== count($current)) {
                $role->permissions = json_encode($wanted);
                $role->save();
            }
        }
    }
}
