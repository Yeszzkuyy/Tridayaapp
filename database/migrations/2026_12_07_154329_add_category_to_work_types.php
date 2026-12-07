<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bedakan "bidang teknis" (teknologi: CCTV, VoIP, UPS, ...) dari "tahapan
 * pekerjaan" (survey, instalasi, POC, maintenance). Master Work Type dipakai
 * bersama Project, jadi keduanya tetap ada; hanya pemilih Bidang Teknis di
 * papan Pekerjaan engineer yang menyaring kategori 'field'.
 */
return new class extends Migration
{
    private const STAGE_NAMES = [
        'Survey Lapangan',
        'Instalasi & Aktivasi',
        'Proof of Concept (POC)',
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('work_types', 'category')) {
            Schema::table('work_types', function (Blueprint $table) {
                $table->string('category')->default('field')->after('name');
            });
        }

        DB::table('work_types')
            ->whereIn('name', self::STAGE_NAMES)
            ->update(['category' => 'stage']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('work_types', 'category')) {
            Schema::table('work_types', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }
};
