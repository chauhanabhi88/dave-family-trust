<?php

namespace Modules\Menu\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Menu\Models\Menu;

/**
 * Relabels the legacy Customer screens in the admin sidebar as "Member" on databases that
 * were seeded before the relabel. Rows are matched by route name (`link`), never by id, and
 * only rows whose label differs are touched, so it is safe to run again and does nothing
 * on a database that is already up to date. Links, order and status are never changed.
 */
class MemberMenuLabelSeeder extends Seeder
{
    public const GROUP_LABEL = 'Member Accounts';

    /**
     * @var array<string, string> route name => sidebar label
     */
    public const LABELS = [
        'admin.customer.index' => 'Member List',
        'admin.customer.create' => 'Add Member',
        'admin.customer.deletedCustomer' => 'Deleted Members',
        'admin.customer.group.index' => 'Member Group List',
        'admin.customer.group.create' => 'Add Member Group',
        'admin.customerloginlog.index' => 'Member Login Log',
        'admin.customerLog.index' => 'Member Online Log List',
    ];

    public function run(): void
    {
        foreach (self::LABELS as $link => $label) {
            Menu::where('link', $link)->where('label', '!=', $label)->update(['label' => $label]);
        }

        // "Members" is reserved for the new Member module's own sidebar group, so the legacy
        // parent (found through its child, since ids differ between environments) is renamed.
        $parentId = (int) Menu::where('link', 'admin.customer.index')->value('parent_id');
        if ($parentId > 0) {
            Menu::whereKey($parentId)->where('label', '!=', self::GROUP_LABEL)->update(['label' => self::GROUP_LABEL]);
        }
    }
}
