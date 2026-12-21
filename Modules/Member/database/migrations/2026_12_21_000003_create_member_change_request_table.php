<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_change_request', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_profile_id')->constrained('member_profile')->cascadeOnDelete();
            $table->tinyInteger('type');
            $table->json('payload');
            $table->json('changed_fields');
            $table->tinyInteger('status')->default(1);
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->tinyInteger('verified_override')->default(2);
            $table->timestamps();

            $table->index(['member_profile_id', 'status']);
            $table->index(['status', 'type', 'submitted_at']);
            $table->foreign('reviewed_by')->references('id')->on('admin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_change_request');
    }
};
