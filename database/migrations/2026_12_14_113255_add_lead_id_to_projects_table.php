<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('lead_id')
                ->nullable()
                ->after('customer_id')
                ->constrained('leads')
                ->nullOnDelete();
        });

        // Project lama dari quotation ikut ditautkan ke lead-nya. Jika ada
        // lebih dari satu project untuk lead yang sama (data lama), hanya
        // yang pertama ditautkan agar unique index tetap bisa dibuat.
        $seen = [];
        DB::table('projects')
            ->whereNotNull('proposal_id')
            ->orderBy('id')
            ->get(['id', 'proposal_id'])
            ->each(function ($project) use (&$seen) {
                $leadId = DB::table('proposals')->where('id', $project->proposal_id)->value('lead_id');
                if (! $leadId || isset($seen[$leadId])) {
                    return;
                }

                DB::table('projects')->where('id', $project->id)->update(['lead_id' => $leadId]);
                $seen[$leadId] = true;
            });

        Schema::table('projects', function (Blueprint $table) {
            $table->unique('lead_id');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropUnique(['lead_id']);
            $table->dropForeign(['lead_id']);
            $table->dropColumn('lead_id');
        });
    }
};
