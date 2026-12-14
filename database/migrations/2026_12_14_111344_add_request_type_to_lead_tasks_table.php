<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis request Inside Sales: quotation (default, semua baris lama) atau
 * document (mis. form tender). `document_type` menyimpan jenis dokumen yang
 * diminta, `reference_link` menyimpan tautan format/portal dari Sales.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('lead_tasks', 'request_type')) {
                $table->string('request_type', 20)->default('quotation')->after('opportunity_type')->index();
            }

            if (! Schema::hasColumn('lead_tasks', 'document_type')) {
                $table->string('document_type', 20)->nullable()->after('request_type');
            }

            if (! Schema::hasColumn('lead_tasks', 'reference_link')) {
                $table->string('reference_link', 2048)->nullable()->after('document_type');
            }
        });

        // Baris lama hanya mengenal request quotation/task retail.
        DB::table('lead_tasks')->whereNull('request_type')->update(['request_type' => 'quotation']);
    }

    public function down(): void
    {
        Schema::table('lead_tasks', function (Blueprint $table) {
            if (Schema::hasColumn('lead_tasks', 'reference_link')) {
                $table->dropColumn('reference_link');
            }

            if (Schema::hasColumn('lead_tasks', 'document_type')) {
                $table->dropColumn('document_type');
            }

            if (Schema::hasColumn('lead_tasks', 'request_type')) {
                $table->dropColumn('request_type');
            }
        });
    }
};
