<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Menu\Models\Menu;
use Modules\Role\Models\Role;

/**
 * Admin sidebar rows for the Website entities, under "Home Page" and "Contact". Leaves are
 * keyed by their route name, so running it again is safe. Existing rows (Banner, Block) are
 * left where they are.
 */
class WebsiteMenuSeeder extends Seeder
{
    public function run(): void
    {
        $home = $this->group('Home Page', 8, 'fas fa-home');
        $contact = $this->contactGroup();

        $leaves = [
            [$home, 'Welcome Message', 'admin.website.welcome', 1],
            [$home, 'Important Dates', 'admin.important_date.index', 2],
            [$home, 'Bulletins & Circulars', 'admin.bulletin.index', 3],
            [$home, 'Advertisements', 'admin.advertisement.index', 4],
            [$home, 'Student Corner', 'admin.student_corner.index', 5],
            [$contact, 'Distance Table', 'admin.travel_distance.index', 3],
        ];

        foreach ($leaves as [$parent, $label, $link, $order]) {
            Menu::updateOrCreate(['link' => $link], [
                'label' => $label, 'parent_id' => $parent->id, 'link_target' => 2, 'is_system' => 2,
                'sort_order' => $order, 'status' => config('core.enabled'),
            ]);
        }

        $this->showWelcomeToItsEditors();
    }

    /**
     * The "Welcome Message" row appears only for a role holding its own route name, which nothing
     * granted. Roles that may edit the text get it.
     */
    protected function showWelcomeToItsEditors(): void
    {
        foreach (Role::all() as $role) {
            $current = json_decode((string) $role->permissions, true) ?: [];

            if (in_array('admin.block.edit', $current, true) && ! in_array('admin.website.welcome', $current, true)) {
                $role->permissions = json_encode([...$current, 'admin.website.welcome']);
                $role->save();
            }
        }
    }

    /**
     * The single "Contact" group shared with the Contact module (Contact Messages, Suggestions,
     * Distance Table). Reuses it when it already exists under an earlier name.
     */
    protected function contactGroup(): Menu
    {
        foreach (['Contact', 'Enquiries', 'Contact Page'] as $label) {
            $found = Menu::where('label', $label)->where('parent_id', 0)->whereNull('link')->first();

            if ($found) {
                if ($label !== 'Contact') {
                    $found->update(['label' => 'Contact']);
                }

                return $found;
            }
        }

        return $this->group('Contact', 5, 'fas fa-address-book');
    }

    protected function group(string $label, int $order, string $icon): Menu
    {
        return Menu::firstOrCreate(
            ['label' => $label, 'parent_id' => 0],
            ['link' => null, 'link_target' => 2, 'icon' => $icon, 'is_system' => 2, 'sort_order' => $order, 'status' => config('core.enabled')]
        );
    }
}
