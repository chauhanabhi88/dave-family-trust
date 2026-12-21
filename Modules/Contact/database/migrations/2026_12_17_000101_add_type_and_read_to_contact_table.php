<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact', function (Blueprint $table) {
            if (! Schema::hasColumn('contact', 'type')) {
                $table->tinyInteger('type')->default(1)->after('id');
            }
            if (! Schema::hasColumn('contact', 'is_read')) {
                $table->tinyInteger('is_read')->default(2);
            }
            if (! Schema::hasColumn('contact', 'read_at')) {
                $table->timestamp('read_at')->nullable();
            }
            if (! Schema::hasColumn('contact', 'read_by')) {
                $table->unsignedInteger('read_by')->nullable();
            }
            if (! Schema::hasColumn('contact', 'ip_address')) {
                $table->string('ip_address', 45)->nullable();
            }
            if (! Schema::hasColumn('contact', 'user_agent')) {
                $table->string('user_agent', 255)->nullable();
            }
        });

        Schema::table('contact', function (Blueprint $table) {
            $table->index(['type', 'is_read', 'created_at'], 'contact_type_read_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('contact', function (Blueprint $table) {
            $table->dropIndex('contact_type_read_created_index');
        });

        Schema::table('contact', function (Blueprint $table) {
            $columns = array_filter(
                ['type', 'is_read', 'read_at', 'read_by', 'ip_address', 'user_agent'],
                fn (string $column) => Schema::hasColumn('contact', $column)
            );
            $table->dropColumn(array_values($columns));
        });
    }
};
