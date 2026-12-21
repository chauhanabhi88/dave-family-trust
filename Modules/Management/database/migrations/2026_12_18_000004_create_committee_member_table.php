<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_member', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('committee_id');
            $table->string('name');
            $table->string('role', 100)->default('Member');
            $table->string('mobile', 20)->nullable();
            $table->string('photo')->nullable();
            $table->string('photo_thumb')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            // A soft-deleted committee keeps its members; a force delete removes them.
            $table->foreign('committee_id')->references('id')->on('committee')->cascadeOnDelete();
            $table->index(['committee_id', 'status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_member');
    }
};
