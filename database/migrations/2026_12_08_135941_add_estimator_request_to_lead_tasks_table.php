<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_tasks', function (Blueprint $table) {
            $table->foreignId('estimator_request_id')
                ->nullable()
                ->after('lead_id')
                ->constrained('estimator_requests')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lead_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('estimator_request_id');
        });
    }
};
