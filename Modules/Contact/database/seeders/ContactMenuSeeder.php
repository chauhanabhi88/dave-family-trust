<?php

namespace Modules\Contact\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Menu\Models\Menu;

/**
 * Sidebar: an "Enquiries" group holding Contact Messages (the existing row, moved) and the new
 * Suggestions list. Rows are keyed by route name, so running it again is safe.
 */
class ContactMenuSeeder extends Seeder
{
    public function run(): void
    {
        $group = Menu::firstOrCreate(
            ['label' => 'Enquiries', 'parent_id' => 0],
            ['link' => null, 'link_target' => 2, 'icon' => 'fas fa-envelope', 'is_system' => 2, 'sort_order' => 5, 'status' => config('core.enabled')]
        );

        $messages = Menu::where('link', 'admin.contact.index')->first();

        if ($messages) {
            $messages->update(['label' => 'Contact Messages', 'parent_id' => $group->id, 'sort_order' => 1]);
        } else {
            Menu::create(['label' => 'Contact Messages', 'link' => 'admin.contact.index', 'parent_id' => $group->id, 'link_target' => 2, 'is_system' => 2, 'sort_order' => 1, 'status' => config('core.enabled')]);
        }

        Menu::updateOrCreate(['link' => 'admin.suggestion.index'], [
            'label' => 'Suggestions', 'parent_id' => $group->id, 'link_target' => 2, 'is_system' => 2, 'sort_order' => 2, 'status' => config('core.enabled'),
        ]);
    }
}
