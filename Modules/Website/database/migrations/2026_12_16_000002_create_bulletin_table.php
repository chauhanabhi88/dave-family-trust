<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulletin', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title', 255);
            $table->tinyInteger('type')->default(1)->index();
            $table->string('subtitle', 255)->nullable();
            $table->string('file', 255);
            $table->unsignedInteger('file_size')->default(0);
            $table->date('publish_date')->index();
            $table->tinyInteger('show_on_home')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'show_on_home', 'sort_order'], 'bulletin_home_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulletin');
    }
};
