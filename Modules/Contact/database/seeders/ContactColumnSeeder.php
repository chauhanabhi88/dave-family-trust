<?php

namespace Modules\Contact\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Column\Models\Column;
use Modules\Menu\Models\Menu;

/**
 * Column picker entries for the Contact Messages and Suggestions grids. Run after ContactMenuSeeder.
 */
class ContactColumnSeeder extends Seeder
{
    /**
     * @var array<string, array<string, array{0: bool, 1: bool}>> code => [shown by default, sortable]
     */
    protected array $grids = [
        'admin.contact.index' => ['is_read' => [true, true]],
        'admin.suggestion.index' => [
            'id' => [true, true], 'name' => [true, true], 'email' => [true, true], 'contact_number' => [false, true],
            'is_read' => [true, true], 'created_at' => [true, true],
        ],
    ];

    public function run(): void
    {
        foreach ($this->grids as $link => $columns) {
            $menuId = Menu::where('link', $link)->value('id');
            if (! $menuId) {
                continue;
            }

            $position = (int) Column::where('menu_id', $menuId)->max('sort_order');
            foreach ($columns as $code => [$default, $sortable]) {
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
}
