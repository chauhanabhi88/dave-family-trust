<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_family', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_profile_id')->constrained('member_profile')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('relationship', 30);
            $table->date('date_of_birth')->nullable();
            $table->string('photo')->nullable();
            $table->string('photo_thumb')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['member_profile_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_family');
    }
};
