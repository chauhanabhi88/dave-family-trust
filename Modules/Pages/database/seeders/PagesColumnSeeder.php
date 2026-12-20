<?php

namespace Modules\Pages\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Column\Models\Column;
use Modules\Menu\Models\Menu;

/**
 * Adds the Type and PDF columns to the Pages grid's column picker. Existing columns are left alone.
 */
class PagesColumnSeeder extends Seeder
{
    public function run(): void
    {
        $menuId = Menu::where('link', 'admin.page.index')->value('id');

        if (! $menuId) {
            return;
        }

        $extra = [
            'page_type' => [true, true],
            'pdf_file' => [true, false],
            'sort_order' => [false, true],
        ];

        $position = (int) Column::where('menu_id', $menuId)->max('sort_order');

        foreach ($extra as $code => [$default, $sortable]) {
            $label = ucwords(str_replace('_', ' ', $code));
            $position++;
            Column::updateOrCreate(['code' => $code, 'menu_id' => $menuId], [
                'name' => $label,
                'description' => $label,
                'sort_order' => $position,
                'is_default' => $default ? 1 : 0,
                'is_sortable' => $sortable ? 1 : 2,
            ]);
        }
    }
}
