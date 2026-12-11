<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus modul Account Manager yang tidak dipakai di alur bisnis.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['account_manager_id']);
            $table->dropColumn('account_manager_id');
        });

        Schema::dropIfExists('account_managers');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('account_managers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('account_manager_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
        });
    }
};
