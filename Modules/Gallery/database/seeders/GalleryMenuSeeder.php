<?php

namespace Modules\Gallery\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Menu\Models\Menu;
use Modules\Role\Models\Role;

/**
 * Sidebar group "Gallery", keyed by route name so a re-run is safe. The master_admin and admin
 * roles receive the Gallery permissions; keys are only ever added.
 */
class GalleryMenuSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    protected array $roles = ['master_admin', 'admin'];

    public function run(): void
    {
        $group = Menu::firstOrCreate(
            ['label' => 'Gallery', 'parent_id' => 0],
            ['link' => null, 'link_target' => 2, 'icon' => 'fas fa-images', 'is_system' => 2, 'sort_order' => 2, 'status' => config('core.enabled')]
        );

        $leaves = ['admin.gallery_album.index' => 'Albums', 'admin.gallery_album.create' => 'Add Album'];

        $order = 0;
        foreach ($leaves as $link => $label) {
            Menu::firstOrCreate(['link' => $link], [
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
