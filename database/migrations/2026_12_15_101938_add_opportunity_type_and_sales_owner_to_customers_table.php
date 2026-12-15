<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyatukan kategori jalur (Retail/Inside Sales vs Project/Sales) dan
 * Sales Owner internal pada master Customer. Data lama di-backfill supaya
 * customer yang berasal dari Inside Sales otomatis terdeteksi Retail.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('customers', 'opportunity_type')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('opportunity_type', 20)->default('project')->after('status');
                $table->index('opportunity_type');
            });
        }

        if (! Schema::hasColumn('customers', 'sales_owner_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->foreignId('sales_owner_id')
                    ->nullable()
                    ->after('created_by')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        $this->backfill();
    }

    public function down(): void
    {
        if (Schema::hasColumn('customers', 'sales_owner_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropConstrainedForeignId('sales_owner_id');
            });
        }

        if (Schema::hasColumn('customers', 'opportunity_type')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropIndex(['opportunity_type']);
                $table->dropColumn('opportunity_type');
            });
        }
    }

    private function backfill(): void
    {
        $insideSalesUserIds = [];
        if (Schema::hasTable('roles') && Schema::hasTable('model_has_roles')) {
            $insideSalesUserIds = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('roles.name', 'inside-sales')
                ->pluck('model_has_roles.model_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $retailLeadCustomerIds = [];
        if (Schema::hasTable('leads')) {
            $retailLeadCustomerIds = DB::table('leads')
                ->where('opportunity_type', 'retail')
                ->whereNotNull('customer_id')
                ->pluck('customer_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();
        }

        $retailProposalCustomerIds = [];
        $retailDirectNames = [];
        if (Schema::hasTable('proposals')) {
            $retailProposalCustomerIds = DB::table('proposals')
                ->join('leads', 'leads.id', '=', 'proposals.lead_id')
                ->where('proposals.is_retail', true)
                ->whereNotNull('leads.customer_id')
                ->pluck('leads.customer_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();

            if (Schema::hasColumn('proposals', 'sales_owner_id')) {
                $retailDirectNames = DB::table('proposals')
                    ->whereNull('lead_id')
                    ->where('proposals.is_retail', true)
                    ->whereNotNull('customer')
                    ->pluck('customer')
                    ->map(fn ($name) => mb_strtolower(trim((string) $name)))
                    ->filter()
                    ->unique()
                    ->all();
            } else {
                $retailDirectNames = DB::table('proposals')
                    ->whereNull('lead_id')
                    ->where('proposals.is_retail', true)
                    ->whereNotNull('customer')
                    ->pluck('customer')
                    ->map(fn ($name) => mb_strtolower(trim((string) $name)))
                    ->filter()
                    ->unique()
                    ->all();
            }
        }

        DB::table('customers')
            ->orderBy('id')
            ->chunkById(500, function ($customers) use (
                $insideSalesUserIds,
                $retailLeadCustomerIds,
                $retailProposalCustomerIds,
                $retailDirectNames,
            ) {
                foreach ($customers as $customer) {
                    $ownerId = null;
                    if (Schema::hasTable('leads')) {
                        $ownerId = DB::table('leads')
                            ->where('customer_id', $customer->id)
                            ->whereNotNull('assigned_to')
                            ->orderByDesc('id')
                            ->value('assigned_to');
                    }

                    if (! $ownerId && Schema::hasTable('proposals') && Schema::hasColumn('proposals', 'sales_owner_id')) {
                        $ownerId = DB::table('proposals')
                            ->join('leads', 'leads.id', '=', 'proposals.lead_id')
                            ->where('leads.customer_id', $customer->id)
                            ->whereNotNull('proposals.sales_owner_id')
                            ->orderByDesc('proposals.id')
                            ->value('proposals.sales_owner_id');
                    }

                    $ownerId ??= $customer->created_by;

                    $isRetail = in_array((int) $customer->id, $retailLeadCustomerIds, true)
                        || in_array((int) $customer->id, $retailProposalCustomerIds, true)
                        || in_array((int) $customer->created_by, $insideSalesUserIds, true)
                        || in_array(mb_strtolower(trim((string) $customer->name)), $retailDirectNames, true);

                    $updates = [
                        'opportunity_type' => $isRetail
                            ? 'retail'
                            : (($customer->opportunity_type ?? null) ?: 'project'),
                    ];

                    if (! $customer->sales_owner_id && $ownerId) {
                        $updates['sales_owner_id'] = $ownerId;
                    }

                    DB::table('customers')->where('id', $customer->id)->update($updates);
                }
            });
    }
};
