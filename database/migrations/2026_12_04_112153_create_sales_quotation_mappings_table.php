<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_quotation_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('sales_name');
            $table->string('company_code', 10);
            $table->string('sales_code', 20);
            $table->string('spreadsheet_title');
            $table->string('spreadsheet_id')->nullable();
            $table->string('template_tab_name')->default('TEMPLATE');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['sales_name', 'company_code']);
            $table->index(['user_id', 'company_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_quotation_mappings');
    }
};
