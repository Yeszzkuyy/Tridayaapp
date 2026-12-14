<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rapikan kategori Work Type lama: nama tahapan pekerjaan yang dibuat oleh
 * seeder lama masih tersimpan sebagai 'field' karena kolom category baru
 * ditambahkan setelah data dibuat. Tanpa ini, dropdown "Jenis Pekerjaan"
 * pada form project bisa kosong.
 */
return new class extends Migration
{
    private const STAGE_NAMES = [
        'Survey Lapangan',
        'Instalasi & Aktivasi',
        'Proof of Concept (POC)',
        'Maintenance & Troubleshooting',
        'Demo Produk',
        'Survey',
        'POC',
        'Instalasi',
        'Troubleshooting',
        'Maintenance',
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('work_types', 'category')) {
            return;
        }

        DB::table('work_types')
            ->whereIn('name', self::STAGE_NAMES)
            ->update(['category' => 'stage']);
    }

    public function down(): void
    {
        // Tidak dikembalikan: kategori lama tidak bisa dibedakan lagi dengan
        // aman setelah data terbarui.
    }
};
