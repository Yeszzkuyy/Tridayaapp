<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inside_sales_archive_folders', function (Blueprint $table) {
            // Nama folder sekarang boleh sama di parent yang berbeda, jadi
            // uniqueness lama per PT dilepas. Validasi sibling dilakukan di
            // controller agar root (parent_id null) juga unik.
            $table->dropUnique(['pt_group', 'name']);

            $table->foreignId('parent_id')
                ->nullable()
                ->after('id')
                ->constrained('inside_sales_archive_folders')
                ->cascadeOnDelete();

            $table->index(['parent_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('inside_sales_archive_folders', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropIndex(['parent_id', 'name']);
            $table->dropColumn('parent_id');
            $table->unique(['pt_group', 'name']);
        });
    }
};
