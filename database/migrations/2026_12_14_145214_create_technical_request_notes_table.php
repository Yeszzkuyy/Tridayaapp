<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat keterangan pekerjaan engineer. Sebelumnya technical_result hanya
 * menyimpan satu teks dan saling menimpa; sekarang setiap simpanan menjadi
 * satu catatan baru. technical_result tetap diisi teks terbaru agar workflow
 * dan tampilan ringkas tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technical_request_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technical_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['technical_request_id', 'created_at']);
        });

        // Pindahkan keterangan lama menjadi catatan pertama.
        DB::table('technical_requests')
            ->whereNotNull('technical_result')
            ->where('technical_result', '!=', '')
            ->orderBy('id')
            ->chunkById(200, function ($requests) {
                $now = now();
                $rows = [];

                foreach ($requests as $request) {
                    $rows[] = [
                        'technical_request_id' => $request->id,
                        'user_id' => $request->assigned_technician_id,
                        'body' => $request->technical_result,
                        'created_at' => $request->updated_at ?? $request->created_at ?? $now,
                        'updated_at' => $request->updated_at ?? $request->created_at ?? $now,
                    ];
                }

                if ($rows !== []) {
                    DB::table('technical_request_notes')->insert($rows);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('technical_request_notes');
    }
};
