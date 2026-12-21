<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donor_story', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedTinyInteger('source');
            $table->unsignedInteger('donation_id')->nullable()->unique();
            $table->string('donor_name', 150);
            $table->string('city', 100)->nullable();
            $table->string('photo')->nullable();
            $table->string('photo_thumb')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->unsignedTinyInteger('show_amount')->default(2);
            $table->date('donation_date')->nullable()->index();
            $table->string('purpose', 150)->nullable();
            $table->string('story', 500)->nullable();
            $table->unsignedTinyInteger('consent_confirmed')->default(2);
            $table->unsignedInteger('consent_recorded_by')->nullable();
            $table->timestamp('consent_recorded_at')->nullable();
            $table->unsignedTinyInteger('is_featured')->default(2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'is_featured', 'sort_order']);
            $table->foreign('donation_id')->references('id')->on('donation')->restrictOnDelete();
            $table->foreign('consent_recorded_by')->references('id')->on('admin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_story');
    }
};
