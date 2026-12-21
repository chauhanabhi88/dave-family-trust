<?php

namespace Modules\Donation\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Column\Models\Column;
use Modules\Menu\Models\Menu;

/**
 * Grid column definitions (the column picker). Run after DonationMenuSeeder: columns belong to
 * the sidebar row that links to the grid.
 */
class DonationColumnSeeder extends Seeder
{
    /**
     * Menu link => [code => [shown by default, sortable]].
     *
     * @var array<string, array<string, array{0: bool, 1: bool}>>
     */
    protected array $grids = [
        'admin.donation.index' => [
            'created_at' => [true, true], 'reference' => [true, true], 'donor_name' => [true, true],
            'donor_phone' => [true, true], 'amount' => [true, true], 'payment_method' => [true, true],
            'upi_reference' => [true, true], 'payment_date' => [true, true], 'status' => [true, true],
            'duplicate' => [true, false], 'receipt_no' => [true, true], 'receipt_email_count' => [true, true],
            'story' => [true, false], 'id' => [false, true],
        ],
        'admin.donor_story.index' => [
            'id' => [false, true], 'photo' => [true, false], 'donor_name' => [true, true], 'city' => [true, true],
            'purpose' => [true, true], 'amount' => [true, true], 'donation_date' => [true, true],
            'source' => [true, true], 'is_featured' => [true, true], 'sort_order' => [true, true],
            'status' => [true, true], 'updated_at' => [false, true],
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
