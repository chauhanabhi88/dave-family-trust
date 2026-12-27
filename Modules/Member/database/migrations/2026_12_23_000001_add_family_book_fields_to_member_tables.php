<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fields of the Trust's printed family book. All are optional, so existing rows stay valid.
     */
    public function up(): void
    {
        Schema::table('member_profile', function (Blueprint $table) {
            $table->unsignedInteger('family_number')->nullable()->index();
            $table->string('gotra', 100)->nullable();
            $table->tinyInteger('marital_status')->nullable();
            $table->text('home_address')->nullable();
            $table->string('alternate_mobile', 20)->nullable();
        });

        Schema::table('member_family', function (Blueprint $table) {
            $table->tinyInteger('marital_status')->nullable();
            $table->string('education', 150)->nullable();
            $table->string('occupation', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('member_profile', function (Blueprint $table) {
            $table->dropIndex(['family_number']);
            $table->dropColumn(['family_number', 'gotra', 'marital_status', 'home_address', 'alternate_mobile']);
        });

        Schema::table('member_family', function (Blueprint $table) {
            $table->dropColumn(['marital_status', 'education', 'occupation']);
        });
    }
};
