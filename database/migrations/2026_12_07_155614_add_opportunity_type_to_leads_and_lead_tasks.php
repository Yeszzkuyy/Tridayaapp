<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategorisasi peluang Retail vs Project.
 *
 * Retail = jalur cepat Inside Sales; Project = Sales lapangan. Kolom
 * `opportunity_type` disimpan di lead dan task agar quotation bisa mewarisi
 * kategori dari sumbernya. Quotation sendiri memakai `proposals.is_retail`
 * yang sudah ada, jadi tidak diduplikasi di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (! Schema::hasColumn('leads', 'opportunity_type')) {
                $table->string('opportunity_type', 20)->default('project')->after('segment');
            }
        });

        Schema::table('lead_tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('lead_tasks', 'opportunity_type')) {
                $table->string('opportunity_type', 20)->default('project')->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasColumn('leads', 'opportunity_type')) {
                $table->dropColumn('opportunity_type');
            }
        });

        Schema::table('lead_tasks', function (Blueprint $table) {
            if (Schema::hasColumn('lead_tasks', 'opportunity_type')) {
                $table->dropColumn('opportunity_type');
            }
        });
    }
};
