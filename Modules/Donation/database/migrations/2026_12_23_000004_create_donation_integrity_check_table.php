<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_integrity_check', function (Blueprint $table) {
            $table->id();
            $table->timestamp('checked_at')->index();
            $table->string('trigger', 20);
            $table->unsignedTinyInteger('result');
            $table->char('fingerprint', 64);
            $table->json('details');
            $table->timestamp('alerted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_integrity_check');
    }
};
