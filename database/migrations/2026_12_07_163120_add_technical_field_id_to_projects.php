<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bidang teknis untuk Project. Dipakai sebagai nilai awal (default) saat
 * membuat Work dari project tersebut, dan tetap bisa diubah per pekerjaan.
 *
 * Nullable: project lama belum punya bidang teknis.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('projects', 'technical_field_id')) {
            return;
        }

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('technical_field_id')
                ->nullable()
                ->after('work_type_id')
                ->constrained('work_types')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('projects', 'technical_field_id')) {
            return;
        }

        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['technical_field_id']);
            $table->dropColumn('technical_field_id');
        });
    }
};
