<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `1` = registered from the frontend and never approved, `2` = not new.
     */
    public function up(): void
    {
        if (Schema::hasColumn('customer', 'is_new')) {
            return;
        }

        Schema::table('customer', function (Blueprint $table) {
            $table->tinyInteger('is_new')->default(2)->after('status');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('customer', 'is_new')) {
            return;
        }

        Schema::table('customer', function (Blueprint $table) {
            $table->dropColumn('is_new');
        });
    }
};
