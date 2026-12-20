<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The admin UI calls customers "Members". This renames the one grid-column label that was
 * stored as data. Only rows still carrying the old text change; the column code stays.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('columns')) {
            return;
        }

        DB::table('columns')->where('name', 'Customer Name')->update(['name' => 'Member Name']);
        DB::table('columns')->where('description', 'Customer Name ')->update(['description' => 'Member Name']);
    }

    public function down(): void
    {
        // Label-only change; nothing to restore.
    }
};
