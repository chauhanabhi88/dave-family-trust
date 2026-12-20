<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_achievement', function (Blueprint $table) {
            $table->increments('id');
            $table->string('student_name', 150);
            $table->string('photo', 255);
            $table->string('photo_thumb', 255)->nullable();
            $table->tinyInteger('category')->default(1)->index();
            $table->string('achievement', 200);
            $table->string('award', 100)->nullable();
            $table->string('event_name', 150)->nullable();
            $table->string('class_or_course', 100)->nullable();
            $table->string('institution', 150)->nullable();
            $table->string('parent_name', 150)->nullable();
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->string('city', 100)->nullable();
            $table->date('achievement_date')->index();
            $table->text('description')->nullable();
            $table->tinyInteger('guardian_consent')->default(2);
            $table->unsignedInteger('consent_recorded_by')->nullable();
            $table->timestamp('consent_recorded_at')->nullable();
            $table->tinyInteger('show_on_home')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'show_on_home', 'achievement_date'], 'student_achievement_home_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_achievement');
    }
};
