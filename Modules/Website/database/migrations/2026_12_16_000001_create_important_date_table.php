<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('important_date', function (Blueprint $table) {
            $table->increments('id');
            $table->string('date_label', 100);
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->date('event_date')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'sort_order'], 'important_date_status_sort_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('important_date');
    }
};
