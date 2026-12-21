<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Financial records: there is no soft delete and nothing deletes a row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation', function (Blueprint $table) {
            $table->increments('id');
            $table->uuid('uuid')->unique();
            $table->string('reference', 20)->unique();
            $table->string('donor_name', 150);
            $table->string('donor_email', 191)->index();
            $table->string('donor_phone', 20);
            $table->string('donor_city', 100)->nullable();
            $table->unsignedInteger('customer_id')->nullable();
            $table->decimal('amount', 10, 2);
            $table->decimal('amount_corrected_from', 10, 2)->nullable();
            $table->char('currency', 3)->default('INR');
            $table->unsignedTinyInteger('payment_method');
            $table->string('upi_reference', 40)->nullable()->index();
            $table->string('upi_reference_normalized', 40)->nullable()->index();
            $table->date('payment_date')->index();
            $table->string('screenshot_path');
            $table->char('screenshot_hash', 64)->index();
            $table->text('donor_message')->nullable();
            $table->unsignedTinyInteger('consent_show_name')->default(2);
            $table->unsignedTinyInteger('consent_show_amount')->default(2);
            $table->string('donor_photo_path')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamp('verified_at')->nullable()->index();
            $table->unsignedInteger('verified_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->unsignedInteger('rejected_by')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('admin_note')->nullable();
            $table->string('receipt_no', 40)->nullable()->unique();
            $table->string('receipt_file')->nullable();
            $table->timestamp('receipt_emailed_at')->nullable();
            $table->unsignedSmallInteger('receipt_email_count')->default(0);
            $table->timestamp('refunded_at')->nullable();
            $table->unsignedInteger('refunded_by')->nullable();
            $table->string('refund_note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->foreign('customer_id')->references('id')->on('customer')->nullOnDelete();
            $table->foreign('verified_by')->references('id')->on('admin')->nullOnDelete();
            $table->foreign('rejected_by')->references('id')->on('admin')->nullOnDelete();
            $table->foreign('refunded_by')->references('id')->on('admin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation');
    }
};
