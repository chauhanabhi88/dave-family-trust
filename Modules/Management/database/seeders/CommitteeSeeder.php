<?php

namespace Modules\Management\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Management\Models\Committee;

/**
 * The committee shown in the approved designs. Nothing is overwritten on a re-run, and a
 * committee the Trust has deleted stays deleted.
 */
class CommitteeSeeder extends Seeder
{
    public function run(): void
    {
        Committee::withTrashed()->firstOrCreate(
            ['slug' => 'website-committee'],
            ['name' => 'Website Committee', 'status' => config('core.enabled'), 'sort_order' => 1]
        );
    }
}
