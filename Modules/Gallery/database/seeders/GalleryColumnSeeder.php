<?php

namespace Modules\Gallery\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Column\Models\Column;
use Modules\Menu\Models\Menu;

/**
 * Grid column definitions (the column picker) for the album list. Run after GalleryMenuSeeder:
 * columns belong to the sidebar row that links to the grid.
 */
class GalleryColumnSeeder extends Seeder
{
    /**
     * Each column: code => [shown by default, sortable].
     *
     * @var array<string, array{0: bool, 1: bool}>
     */
    protected array $columns = [
        'id' => [true, true], 'cover' => [true, false], 'title' => [true, true], 'photo_count' => [true, false],
        'album_date' => [true, true], 'sort_order' => [true, true], 'status' => [true, true], 'updated_at' => [false, true],
    ];

    public function run(): void
    {
        $menuId = Menu::where('link', 'admin.gallery_album.index')->value('id');
        if (! $menuId) {
            return;
        }

        $position = 0;
        foreach ($this->columns as $code => [$default, $sortable]) {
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
