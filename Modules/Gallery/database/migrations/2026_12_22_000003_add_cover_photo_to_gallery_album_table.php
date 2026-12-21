<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_album', function (Blueprint $table) {
            $table->unsignedInteger('cover_photo_id')->nullable()->after('meta_description');
            $table->foreign('cover_photo_id')->references('id')->on('gallery_photo')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gallery_album', function (Blueprint $table) {
            $table->dropForeign(['cover_photo_id']);
            $table->dropColumn('cover_photo_id');
        });
    }
};
