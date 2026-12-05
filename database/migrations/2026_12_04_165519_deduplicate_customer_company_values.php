<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Data lama menyimpan nama customer di kolom name dan company sekaligus.
     * Kosongkan company yang isinya sama dengan name supaya tidak tampil
     * dobel. Company yang memang berbeda tidak disentuh.
     */
    public function up(): void
    {
        DB::table('customers')
            ->whereNotNull('company')
            ->whereRaw('LOWER(TRIM(company)) = LOWER(TRIM(name))')
            ->update(['company' => null]);
    }

    /**
     * Nilai lama tidak dipulihkan: menyalin name ke company justru
     * mengembalikan data dobel yang sedang dibersihkan.
     */
    public function down(): void
    {
        // no-op
    }
};
