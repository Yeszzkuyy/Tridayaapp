<?php

namespace Database\Seeders;

use App\Models\WorkType;
use Illuminate\Database\Seeder;

/**
 * Bidang teknis awal untuk memisahkan papan Pekerjaan engineer.
 * Idempoten: aman dijalankan berulang, tidak menimpa nama yang sudah diubah.
 */
class WorkFieldSeeder extends Seeder
{
    public function run(): void
    {
        $fields = [
            'Video Conference',
            'IP Phone / VoIP',
            'UPS & Power',
            'CCTV & Security',
            'Networking / Firewall',
        ];

        foreach ($fields as $name) {
            WorkType::firstOrCreate(
                ['name' => $name],
                ['category' => WorkType::CATEGORY_FIELD]
            );
        }
    }
}
