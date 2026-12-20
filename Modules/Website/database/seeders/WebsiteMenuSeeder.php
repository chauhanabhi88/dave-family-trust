<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Menu\Models\Menu;

/**
 * Admin sidebar rows for the Website entities, under "Home Page" and "Contact Page". Leaves are
 * keyed by their route name, so running it again is safe. Existing rows (Banner, Block) are
 * left where they are.
 */
class WebsiteMenuSeeder extends Seeder
{
    public function run(): void
    {
        $home = $this->group('Home Page', 8, 'fas fa-home');
        $contact = $this->group('Contact Page', 9, 'fas fa-address-book');

        $leaves = [
            [$home, 'Welcome Message', 'admin.website.welcome', 1],
            [$home, 'Important Dates', 'admin.important_date.index', 2],
            [$home, 'Bulletins & Circulars', 'admin.bulletin.index', 3],
            [$home, 'Advertisements', 'admin.advertisement.index', 4],
            [$home, 'Student Corner', 'admin.student_corner.index', 5],
            [$contact, 'Distance Table', 'admin.travel_distance.index', 1],
        ];

        foreach ($leaves as [$parent, $label, $link, $order]) {
            Menu::updateOrCreate(['link' => $link], [
                'label' => $label, 'parent_id' => $parent->id, 'link_target' => 2, 'is_system' => 2,
                'sort_order' => $order, 'status' => config('core.enabled'),
            ]);
        }
    }

    protected function group(string $label, int $order, string $icon): Menu
    {
        return Menu::firstOrCreate(
            ['label' => $label, 'parent_id' => 0],
            ['link' => null, 'link_target' => 2, 'icon' => $icon, 'is_system' => 2, 'sort_order' => $order, 'status' => config('core.enabled')]
        );
    }
}
