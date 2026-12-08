<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode produk/jasa per baris quotation, mis. `NTI-BRC-CX30` atau
 * `VAS-INST-001`. Prefix PT disimpan apa adanya agar dokumen lama tidak
 * berubah saat PT quotation diganti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal_items', function (Blueprint $table) {
            if (! Schema::hasColumn('proposal_items', 'item_code')) {
                $table->string('item_code', 100)->nullable()->after('product_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('proposal_items', function (Blueprint $table) {
            if (Schema::hasColumn('proposal_items', 'item_code')) {
                $table->dropColumn('item_code');
            }
        });
    }
};
