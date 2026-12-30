<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer', function (Blueprint $table) {
            // 1 = must set a new password at next login, 2 = no. Matches the is_new convention.
            $table->tinyInteger('must_change_password')->default(2)->after('is_new');
        });
    }

    public function down(): void
    {
        Schema::table('customer', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
