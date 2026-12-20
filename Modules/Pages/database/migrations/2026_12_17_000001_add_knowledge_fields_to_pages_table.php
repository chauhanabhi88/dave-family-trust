<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            if (! Schema::hasColumn('pages', 'page_type')) {
                $table->tinyInteger('page_type')->default(1)->after('status');
            }
            if (! Schema::hasColumn('pages', 'pdf_file')) {
                $table->string('pdf_file', 255)->nullable();
            }
            if (! Schema::hasColumn('pages', 'pdf_size')) {
                $table->unsignedInteger('pdf_size')->nullable();
            }
            if (! Schema::hasColumn('pages', 'pdf_label')) {
                $table->string('pdf_label', 60)->nullable();
            }
            if (! Schema::hasColumn('pages', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0);
            }
            if (! Schema::hasColumn('pages', 'show_in_menu')) {
                $table->tinyInteger('show_in_menu')->default(2);
            }
            if (! Schema::hasColumn('pages', 'show_in_quick_links')) {
                $table->tinyInteger('show_in_quick_links')->default(2);
            }
            if (! Schema::hasColumn('pages', 'share_image')) {
                $table->string('share_image', 255)->nullable();
            }
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->index(['page_type', 'status', 'sort_order'], 'pages_type_status_sort_index');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropIndex('pages_type_status_sort_index');
        });

        Schema::table('pages', function (Blueprint $table) {
            $columns = array_filter(
                ['page_type', 'pdf_file', 'pdf_size', 'pdf_label', 'sort_order', 'show_in_menu', 'show_in_quick_links', 'share_image'],
                fn (string $column) => Schema::hasColumn('pages', $column)
            );
            $table->dropColumn(array_values($columns));
        });
    }
};
