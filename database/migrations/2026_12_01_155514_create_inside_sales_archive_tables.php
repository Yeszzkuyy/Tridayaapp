<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inside_sales_archive_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('pt_group', 10);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['pt_group', 'name']);
            $table->index('pt_group');
        });

        Schema::create('inside_sales_archive_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')
                ->constrained('inside_sales_archive_folders')
                ->cascadeOnDelete();
            $table->string('title');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['folder_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inside_sales_archive_files');
        Schema::dropIfExists('inside_sales_archive_folders');
    }
};
