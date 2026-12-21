<?php

namespace Modules\Contact\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Menu\Models\Menu;
use Modules\Role\Models\Role;

/**
 * Sidebar: one "Contact" group holding Contact Messages (the existing row, moved), Suggestions and,
 * from the Website module, the Distance Table. Rows are keyed by route name, so running it again is
 * safe.
 *
 * The group may already exist under an earlier name ("Enquiries", or the Website module's "Contact
 * Page"); it is renamed and the old group merged into it. The sidebar renders a row that has
 * children as a folder without a link, so Contact Messages must stay a leaf: anything nested under
 * it is lifted out. Roles that can already open Contact Messages also receive the matching
 * Suggestions permissions, otherwise the new link would stay hidden until the role is edited.
 */
class ContactMenuSeeder extends Seeder
{
    /**
     * Permission a role must already hold => keys it receives along with it.
     *
     * @var array<string, list<string>>
     */
    protected array $grants = [
        'admin.contact.index' => ['admin.contact.mark_read', 'admin.suggestion.index', 'admin.suggestion.filters', 'admin.suggestion.mark_read'],
        'admin.contact.export' => ['admin.suggestion.export'],
        'admin.contact.view' => ['admin.suggestion.view'],
        'admin.contact.delete' => ['admin.suggestion.delete'],
        'admin.contact.mass_delete' => ['admin.suggestion.mass_delete'],
    ];

    public function run(): void
    {
        $group = $this->group();

        $messages = Menu::where('link', 'admin.contact.index')->first();

        if ($messages) {
            $messages->update(['label' => 'Contact Messages', 'parent_id' => $group->id, 'sort_order' => 1]);
        } else {
            $messages = Menu::create(['label' => 'Contact Messages', 'link' => 'admin.contact.index', 'parent_id' => $group->id, 'link_target' => 2, 'is_system' => 2, 'sort_order' => 1, 'status' => config('core.enabled')]);
        }

        $this->liftChildren($messages, $group);
        $this->mergeLegacyGroup($group);

        Menu::updateOrCreate(['link' => 'admin.suggestion.index'], [
            'label' => 'Suggestions', 'parent_id' => $group->id, 'link_target' => 2, 'is_system' => 2, 'sort_order' => 2, 'status' => config('core.enabled'),
        ]);

        $this->grantPermissions();
    }

    /**
     * The top-level "Contact" group, renamed from "Enquiries" or "Contact Page" when one of those
     * is already there.
     */
    protected function group(): Menu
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

        return Menu::create(['label' => 'Contact', 'link' => null, 'link_target' => 2, 'icon' => 'fas fa-address-book', 'is_system' => 2, 'sort_order' => 5, 'status' => config('core.enabled')]);
    }

    /**
     * Rows nested under Contact Messages: link-less groups go to the top level (the legacy merge
     * below then folds them in), leaves go straight into the Contact group.
     */
    protected function liftChildren(Menu $messages, Menu $group): void
    {
        Menu::where('parent_id', $messages->id)->where(function ($query) {
            $query->whereNull('link')->orWhere('link', '');
        })->update(['parent_id' => 0]);

        Menu::where('parent_id', $messages->id)->update(['parent_id' => $group->id]);
    }

    /**
     * A leftover top-level "Contact Page" group (empty or not) is folded into the Contact group.
     */
    protected function mergeLegacyGroup(Menu $group): void
    {
        $legacy = Menu::where('label', 'Contact Page')->where('parent_id', 0)->whereNull('link')->where('id', '!=', $group->id)->first();

        if (! $legacy) {
            return;
        }

        Menu::where('parent_id', $legacy->id)->update(['parent_id' => $group->id]);
        $legacy->delete();
    }

    protected function grantPermissions(): void
    {
        foreach (Role::all() as $role) {
            $current = json_decode((string) $role->permissions, true);

            if (! is_array($current)) {
                continue;
            }

            $wanted = $current;

            foreach ($this->grants as $held => $keys) {
                if (in_array($held, $current, true)) {
                    $wanted = array_merge($wanted, $keys);
                }
            }

            $wanted = array_values(array_unique($wanted));

            if (count($wanted) !== count($current)) {
                $role->permissions = json_encode($wanted);
                $role->save();
            }
        }
    }
}
