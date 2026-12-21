<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Holds approved, live data only; anything waiting for approval sits in member_change_request.
     * The customer row is the single soft-delete switch, so there is no deleted_at here.
     */
    public function up(): void
    {
        Schema::create('member_profile', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('customer_id')->unique();
            $table->string('slug', 191)->unique();
            $table->string('photo')->nullable();
            $table->string('photo_thumb')->nullable();
            $table->tinyInteger('gender')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('location', 150)->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('state_code', 10)->nullable();
            $table->string('country_code', 3)->default('IN');
            $table->string('education', 150)->nullable();
            $table->string('occupation', 150)->nullable();
            $table->string('designation', 150)->nullable();
            $table->string('employer_name', 150)->nullable();
            $table->text('business_address')->nullable();
            $table->string('business_phone', 20)->nullable();
            $table->text('about_me')->nullable();
            $table->tinyInteger('approval_status')->default(2)->index();
            $table->timestamp('approved_at')->nullable()->index();
            $table->unsignedInteger('approved_by')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customer')->cascadeOnDelete();
            $table->foreign('approved_by')->references('id')->on('admin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_profile');
    }
};
