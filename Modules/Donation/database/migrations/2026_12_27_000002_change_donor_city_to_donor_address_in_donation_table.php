<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Members no longer have a city, so a donation records the donor's address instead. Renaming
 * keeps whatever was already entered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donation', function (Blueprint $table) {
            $table->renameColumn('donor_city', 'donor_address');
        });
        Schema::table('donation', function (Blueprint $table) {
            $table->string('donor_address', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('donation', function (Blueprint $table) {
            $table->renameColumn('donor_address', 'donor_city');
        });
        // The column stays 500 wide: narrowing it would cut off addresses.
    }
};
