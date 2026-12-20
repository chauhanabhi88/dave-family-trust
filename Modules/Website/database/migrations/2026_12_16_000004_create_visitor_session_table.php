<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_session', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->char('session_hash', 64)->unique();
            $table->timestamp('last_seen_at')->index();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_session');
    }
};
