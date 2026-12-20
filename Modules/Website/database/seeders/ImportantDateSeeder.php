<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Website\Models\ImportantDate;

class ImportantDateSeeder extends Seeder
{
    public function run(): void
    {
        $dates = [
            ['Kartak Sud 3', "Dada's birth anniversary, get-together and puja"],
            ['Vaishakh Sud 10', "Dada's havan and pratishtha day"],
            ['Aaso Sud 8', "Mataji's havan"],
        ];

        foreach ($dates as $position => [$label, $title]) {
            ImportantDate::updateOrCreate(
                ['date_label' => $label],
                ['title' => $title, 'sort_order' => $position + 1, 'status' => config('core.enabled')]
            );
        }
    }
}
