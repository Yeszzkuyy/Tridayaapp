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
        Schema::table('sizing_projects', function (Blueprint $table) {
            $table->string('sizing_type', 30)->default('electric');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sizing_projects', function (Blueprint $table) {
            $table->dropColumn('sizing_type');
        });
    }
};
