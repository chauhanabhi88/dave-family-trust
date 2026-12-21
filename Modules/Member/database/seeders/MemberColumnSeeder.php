<?php

namespace Modules\Member\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Column\Models\Column;
use Modules\Menu\Models\Menu;

/**
 * Grid column definitions (the column picker) for the member list and the approval queue. Run
 * after MemberMenuSeeder: columns belong to the sidebar row that links to the grid.
 */
class MemberColumnSeeder extends Seeder
{
    /**
     * Each column: code => [shown by default, sortable].
     *
     * @var array<string, array<string, array{0: bool, 1: bool}>>
     */
    protected array $grids = [
        'admin.member.index' => [
            'id' => [true, true], 'photo' => [true, false], 'name' => [true, true], 'email' => [true, true], 'mobile' => [true, true],
            'city' => [true, true], 'approval_status' => [true, false], 'changes' => [true, false], 'account_status' => [true, false],
            'email_verified' => [true, false], 'registered_at' => [true, true],
        ],
        'admin.member_change.index' => [
            'id' => [true, true], 'name' => [true, false], 'email' => [true, false], 'type' => [true, false], 'changed_fields' => [true, false], 'email_verified' => [true, false],
            'submitted_at' => [true, true], 'status' => [true, false], 'reviewed_by' => [false, false], 'reviewed_at' => [false, true],
        ],
    ];

    public function run(): void
    {
        foreach ($this->grids as $link => $columns) {
            $menuId = Menu::where('link', $link)->value('id');
            if (! $menuId) {
                continue;
            }

            $position = 0;
            foreach ($columns as $code => [$default, $sortable]) {
                $position++;
                Column::updateOrCreate(['code' => $code, 'menu_id' => $menuId], [
                    'name' => ucwords(str_replace('_', ' ', $code)),
                    'description' => ucwords(str_replace('_', ' ', $code)),
                    'sort_order' => $position,
                    'is_default' => $default ? 1 : 0,
                    'is_sortable' => $sortable ? 1 : 2,
                ]);
            }
        }
    }
}
