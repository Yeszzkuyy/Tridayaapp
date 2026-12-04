<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 2B: quotation fleksibel.
 *
 * - Multi-opsi (Opsi 1, Opsi 2, ...) per baris item.
 * - Gambar produk opsional per baris.
 * - Diskon per baris (persen/nominal) + diskon global.
 * - Margin dari buying price + pembulatan ROUNDUP ala Excel.
 * - Instalasi, ongkir, dan tracking retail ringkas.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Retail / direct order tidak wajib terikat lead proyek. Lead tetap
        // tersimpan bila quotation berasal dari lead/task Marketing.
        Schema::table('proposals', function (Blueprint $table) {
            $table->unsignedBigInteger('lead_id')->nullable()->change();
        });

        Schema::table('proposals', function (Blueprint $table) {
            if (! Schema::hasColumn('proposals', 'shipping_cost')) {
                $table->decimal('shipping_cost', 15, 2)->default(0);
            }
            if (! Schema::hasColumn('proposals', 'sales_owner_id')) {
                $table->foreignId('sales_owner_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('proposals', 'include_shipping')) {
                $table->boolean('include_shipping')->default(false);
            }
            if (! Schema::hasColumn('proposals', 'include_installation')) {
                $table->boolean('include_installation')->default(false);
            }
            if (! Schema::hasColumn('proposals', 'global_discount_type')) {
                $table->string('global_discount_type', 10)->nullable();
            }
            if (! Schema::hasColumn('proposals', 'global_discount_value')) {
                $table->decimal('global_discount_value', 15, 2)->default(0);
            }
            if (! Schema::hasColumn('proposals', 'is_retail')) {
                $table->boolean('is_retail')->default(false);
            }
            if (! Schema::hasColumn('proposals', 'google_sheet_tab_name')) {
                $table->string('google_sheet_tab_name', 100)->nullable();
            }
            if (! Schema::hasColumn('proposals', 'google_sheet_synced_at')) {
                $table->timestamp('google_sheet_synced_at')->nullable();
            }
            if (! Schema::hasColumn('proposals', 'client_po_number')) {
                $table->string('client_po_number', 100)->nullable();
            }
            if (! Schema::hasColumn('proposals', 'stock_status')) {
                $table->string('stock_status', 10)->nullable();
            }
            if (! Schema::hasColumn('proposals', 'delivery_receipt_number')) {
                $table->string('delivery_receipt_number', 100)->nullable();
            }
            if (! Schema::hasColumn('proposals', 'retail_completed_at')) {
                $table->timestamp('retail_completed_at')->nullable();
            }
        });

        Schema::table('proposal_items', function (Blueprint $table) {
            if (! Schema::hasColumn('proposal_items', 'option_group')) {
                $table->string('option_group', 60)->default('Opsi 1');
            }
            if (! Schema::hasColumn('proposal_items', 'item_category')) {
                $table->string('item_category', 20)->default('product');
            }
            if (! Schema::hasColumn('proposal_items', 'product_image_path')) {
                $table->string('product_image_path')->nullable();
            }
            if (! Schema::hasColumn('proposal_items', 'buying_price')) {
                $table->decimal('buying_price', 15, 2)->default(0);
            }
            if (! Schema::hasColumn('proposal_items', 'buying_price_tax_mode')) {
                $table->string('buying_price_tax_mode', 10)->default('exclude');
            }
            if (! Schema::hasColumn('proposal_items', 'margin_percent')) {
                $table->decimal('margin_percent', 5, 2)->default(0);
            }
            if (! Schema::hasColumn('proposal_items', 'roundup_step')) {
                $table->integer('roundup_step')->default(-5);
            }
            if (! Schema::hasColumn('proposal_items', 'discount_type')) {
                $table->string('discount_type', 10)->default('percent');
            }
            if (! Schema::hasColumn('proposal_items', 'discount_value')) {
                $table->decimal('discount_value', 15, 2)->default(0);
            }
        });

        // Data lama memakai kolom `discount` sebagai nominal Rupiah.
        // Semua baris dengan diskon > 0 dipertahankan sebagai tipe `amount`
        // agar nominal historis tidak berubah menjadi persen.
        if (Schema::hasColumn('proposal_items', 'discount_type')
            && Schema::hasColumn('proposal_items', 'discount_value')) {
            DB::table('proposal_items')
                ->where('discount', '>', 0)
                ->update([
                    'discount_type' => 'amount',
                    'discount_value' => DB::raw('discount'),
                ]);
        }

        // Perubahan `lead_id` menjadi nullable membangun ulang tabel di
        // SQLite dan dapat mengubah partial unique index menjadi unique
        // biasa. Pasang ulang index versi partial agar revisi (R1, R2, ...)
        // tetap boleh memakai nomor urut induknya.
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS proposals_one_latest_version_unique');
            DB::statement('CREATE UNIQUE INDEX proposals_one_latest_version_unique ON proposals (company_code, quotation_year, sequence_number) WHERE is_latest = true');
        }
    }

    public function down(): void
    {
        Schema::table('proposal_items', function (Blueprint $table) {
            foreach ([
                'discount_value', 'discount_type', 'roundup_step', 'margin_percent',
                'buying_price_tax_mode', 'buying_price', 'product_image_path',
                'item_category', 'option_group',
            ] as $column) {
                if (Schema::hasColumn('proposal_items', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('proposals', function (Blueprint $table) {
            foreach ([
                'retail_completed_at', 'delivery_receipt_number', 'stock_status',
                'client_po_number', 'google_sheet_synced_at', 'google_sheet_tab_name',
                'is_retail', 'global_discount_value', 'global_discount_type',
                'include_installation', 'include_shipping', 'shipping_cost',
                'sales_owner_id',
            ] as $column) {
                if (Schema::hasColumn('proposals', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
