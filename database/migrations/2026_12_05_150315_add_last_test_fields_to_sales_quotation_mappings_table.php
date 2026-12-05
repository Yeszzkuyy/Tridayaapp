<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_quotation_mappings', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_quotation_mappings', 'last_tested_at')) {
                $table->timestamp('last_tested_at')->nullable()->after('is_active');
            }
            if (! Schema::hasColumn('sales_quotation_mappings', 'last_test_status')) {
                $table->string('last_test_status', 10)->nullable()->after('last_tested_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_quotation_mappings', function (Blueprint $table) {
            if (Schema::hasColumn('sales_quotation_mappings', 'last_test_status')) {
                $table->dropColumn('last_test_status');
            }
            if (Schema::hasColumn('sales_quotation_mappings', 'last_tested_at')) {
                $table->dropColumn('last_tested_at');
            }
        });
    }
};
