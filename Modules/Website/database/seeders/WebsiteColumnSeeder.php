<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Column\Models\Column;
use Modules\Menu\Models\Menu;

/**
 * Grid column definitions (the column picker) for each Website list. Run after WebsiteMenuSeeder:
 * columns belong to the sidebar row that links to the grid.
 */
class WebsiteColumnSeeder extends Seeder
{
    /**
     * Each column: code => [shown by default, sortable].
     *
     * @var array<string, array<string, array{0: bool, 1: bool}>>
     */
    protected array $grids = [
        'admin.important_date.index' => [
            'id' => [true, true], 'date_label' => [true, true], 'title' => [true, true], 'event_date' => [false, true],
            'sort_order' => [true, true], 'status' => [true, true], 'updated_at' => [true, true],
        ],
        'admin.bulletin.index' => [
            'id' => [true, true], 'title' => [true, true], 'type' => [true, true], 'publish_date' => [true, true], 'file' => [true, false],
            'show_on_home' => [true, true], 'sort_order' => [false, true], 'status' => [true, true],
        ],
        'admin.travel_distance.index' => [
            'id' => [true, true], 'city' => [true, true], 'distance_km' => [true, true], 'sort_order' => [true, true], 'status' => [true, true],
        ],
        'admin.advertisement.index' => [
            'id' => [true, true], 'image' => [true, false], 'title' => [true, true], 'link_url' => [true, true], 'start_date' => [true, true],
            'end_date' => [true, true], 'live_state' => [true, false], 'sort_order' => [false, true], 'status' => [true, true],
        ],
        'admin.student_corner.index' => [
            'id' => [true, true], 'photo' => [true, false], 'student_name' => [true, true], 'achievement' => [true, true], 'category' => [true, true],
            'award' => [true, true], 'achievement_date' => [true, true], 'guardian_consent' => [true, true], 'show_on_home' => [true, true],
            'sort_order' => [false, true], 'status' => [true, true],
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
