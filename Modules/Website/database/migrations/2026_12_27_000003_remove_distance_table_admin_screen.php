<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Contact Us page no longer shows a distance table, so its admin screen is gone. Its sidebar
 * entry would point at a route that no longer exists. The `travel_distance` table and its rows
 * are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $menuIds = DB::table('menu')->where('link', 'admin.travel_distance.index')->pluck('id');

        DB::table('columns')->whereIn('menu_id', $menuIds)->delete();
        DB::table('menu')->whereIn('id', $menuIds)->delete();
    }

    public function down(): void
    {
        // The screen's code is gone, so there is nothing to link to.
    }
};
