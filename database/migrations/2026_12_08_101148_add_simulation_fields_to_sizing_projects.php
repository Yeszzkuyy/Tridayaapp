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
            $table->string('simulation_type')->nullable()->after('status');
            $table->json('simulation_data')->nullable()->after('simulation_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sizing_projects', function (Blueprint $table) {
            $table->dropColumn(['simulation_type', 'simulation_data']);
        });
    }
};
