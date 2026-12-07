<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bidang teknis untuk semua baris di papan Pekerjaan engineer: request sales,
 * jadwal, survey, instalasi, dan request harga memakai master Work Type yang
 * sama dengan Project supaya daftar kerja bisa dipisah per bidang.
 *
 * Nullable: data lama belum punya bidang dan tetap harus tampil.
 */
return new class extends Migration
{
    private const TABLES = [
        'technical_requests',
        'technician_schedules',
        'surveys',
        'instalasis',
        'price_requests',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (Schema::hasColumn($tableName, 'work_type_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('work_type_id')
                    ->nullable()
                    ->constrained('work_types')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasColumn($tableName, 'work_type_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['work_type_id']);
                $table->dropColumn('work_type_id');
            });
        }
    }
};
