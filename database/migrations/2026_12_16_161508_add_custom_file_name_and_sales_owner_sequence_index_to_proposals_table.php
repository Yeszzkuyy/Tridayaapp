<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nama file/tab spreadsheet yang bisa diedit Sales + nomor urut quotation
 * dihitung per Sales x PT x tahun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            if (! Schema::hasColumn('proposals', 'custom_file_name')) {
                $table->string('custom_file_name', 150)->nullable()->after('google_sheet_tab_name');
            }

            $table->index(
                ['sales_owner_id', 'company_code', 'quotation_year', 'sequence_number'],
                'proposals_sales_quotation_identity_index'
            );
        });

        // Satu dokumen aktif sekarang unik per Sales x PT x tahun x urut.
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS proposals_one_latest_version_unique');
            DB::statement('CREATE UNIQUE INDEX proposals_one_latest_version_unique ON proposals (sales_owner_id, company_code, quotation_year, sequence_number) WHERE is_latest = true');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS proposals_one_latest_version_unique');
            DB::statement('CREATE UNIQUE INDEX proposals_one_latest_version_unique ON proposals (company_code, quotation_year, sequence_number) WHERE is_latest = true');
        }

        Schema::table('proposals', function (Blueprint $table) {
            $table->dropIndex('proposals_sales_quotation_identity_index');

            if (Schema::hasColumn('proposals', 'custom_file_name')) {
                $table->dropColumn('custom_file_name');
            }
        });
    }
};
