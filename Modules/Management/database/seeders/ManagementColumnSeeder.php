<?php

namespace Modules\Management\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Column\Models\Column;
use Modules\Menu\Models\Menu;

/**
 * Grid column definitions (the column picker) for each Management list. Run after
 * ManagementMenuSeeder: columns belong to the sidebar row that links to the grid.
 */
class ManagementColumnSeeder extends Seeder
{
    /**
     * Each column: code => [shown by default, sortable].
     *
     * @var array<string, array<string, array{0: bool, 1: bool}>>
     */
    protected array $grids = [
        'admin.past_chairman.index' => [
            'id' => [true, true], 'photo' => [true, false], 'name' => [true, true], 'designation' => [true, true], 'mobile' => [true, true],
            'sort_order' => [true, true], 'status' => [true, true], 'updated_at' => [false, true],
        ],
        'admin.trustee.index' => [
            'id' => [true, true], 'photo' => [true, false], 'name' => [true, true], 'designation' => [true, true], 'mobile' => [true, true],
            'show_on_home' => [true, true], 'sort_order' => [true, true], 'status' => [true, true], 'updated_at' => [false, true],
        ],
        'admin.committee.index' => [
            'id' => [true, true], 'name' => [true, true], 'slug' => [true, true], 'member_count' => [true, false],
            'sort_order' => [true, true], 'status' => [true, true], 'updated_at' => [false, true],
        ],
        'admin.committee_member.index' => [
            'id' => [true, true], 'photo' => [true, false], 'name' => [true, true], 'role' => [true, true], 'committee' => [true, false],
            'mobile' => [true, true], 'sort_order' => [true, true], 'status' => [true, true],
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
