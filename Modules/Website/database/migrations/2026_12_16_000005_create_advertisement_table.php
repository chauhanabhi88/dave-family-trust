<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertisement', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title', 255);
            $table->string('advertiser_name', 150)->nullable();
            $table->string('image', 255);
            $table->string('image_thumb', 255)->nullable();
            $table->string('link_url', 255)->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'start_date', 'end_date'], 'advertisement_live_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advertisement');
    }
};
