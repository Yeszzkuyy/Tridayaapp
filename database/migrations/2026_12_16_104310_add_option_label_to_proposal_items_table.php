<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('proposal_items', 'option_label')) {
            Schema::table('proposal_items', function (Blueprint $table) {
                $table->string('option_label', 255)->nullable()->after('option_group');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('proposal_items', 'option_label')) {
            Schema::table('proposal_items', function (Blueprint $table) {
                $table->dropColumn('option_label');
            });
        }
    }
};
