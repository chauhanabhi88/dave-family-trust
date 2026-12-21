<?php

namespace Modules\Management\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Menu\Models\Menu;
use Modules\Role\Models\Role;

/**
 * Sidebar group "Management" with its four lists, keyed by route name so a re-run is safe.
 *
 * The sidebar only shows what the signed-in role may open, so the master_admin and admin roles
 * receive the Management permissions here. Keys are only ever added; the Trust can untick any
 * of them in the role editor.
 */
class ManagementMenuSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    protected array $roles = ['master_admin', 'admin'];

    public function run(): void
    {
        $group = Menu::firstOrCreate(
            ['label' => 'Management', 'parent_id' => 0],
            ['link' => null, 'link_target' => 2, 'icon' => 'fas fa-users', 'is_system' => 2, 'sort_order' => 2, 'status' => config('core.enabled')]
        );

        $leaves = [
            'admin.past_chairman.index' => 'Past Chairmen',
            'admin.trustee.index' => 'Board of Trustees',
            'admin.committee.index' => 'Committees',
            'admin.committee_member.index' => 'Committee Members',
        ];

        $order = 0;
        foreach ($leaves as $link => $label) {
            Menu::updateOrCreate(['link' => $link], [
                'label' => $label, 'parent_id' => $group->id, 'link_target' => 2, 'is_system' => 2,
                'sort_order' => ++$order, 'status' => config('core.enabled'),
            ]);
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
