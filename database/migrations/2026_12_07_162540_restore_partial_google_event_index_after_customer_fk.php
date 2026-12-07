<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migration FK customer (2026_11_24_151236) membangun ulang tabel
 * technician_schedules di SQLite dan mengubah partial unique index
 * google_event_id menjadi unique index biasa. Index biasa menolak baris
 * soft-delete dengan google_event_id sama sehingga restore jadwal gagal.
 *
 * Migration ini mengembalikan bentuk partial tanpa menyentuh data.
 */
return new class extends Migration
{
    private const INDEX = 'technician_schedules_google_event_id_active_unique';

    public function up(): void
    {
        $driver = DB::getDriverName();

        if (! in_array($driver, ['sqlite', 'pgsql'], true)) {
            return;
        }

        $hasDuplicates = DB::table('technician_schedules')
            ->select('google_event_id')
            ->whereNotNull('google_event_id')
            ->whereNull('deleted_at')
            ->groupBy('google_event_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS '.self::INDEX);
        DB::statement(
            'CREATE UNIQUE INDEX '.self::INDEX.'
             ON technician_schedules (google_event_id)
             WHERE google_event_id IS NOT NULL AND deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        // Partial index tetap dipertahankan agar tidak membuka celah duplikat.
    }
};
