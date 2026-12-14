<?php

namespace Database\Seeders;

use App\Models\AccountManager;
use App\Models\WorkType;
use App\Models\Customer;
use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Role & Permission + migrasi user existing
        $this->call(RoleAndPermissionSeeder::class);

        // 2. Seed Data Master
        AccountManager::firstOrCreate(['name' => 'AM Ahmad Dhani']);
        AccountManager::firstOrCreate(['name' => 'AM Siti Nurhaliza']);
        AccountManager::firstOrCreate(['name' => 'AM Giring Ganesha']);

        WorkType::firstOrCreate(
            ['name' => 'Survey Lapangan'],
            ['category' => WorkType::CATEGORY_STAGE]
        );
        WorkType::firstOrCreate(
            ['name' => 'Instalasi & Aktivasi'],
            ['category' => WorkType::CATEGORY_STAGE]
        );
        WorkType::firstOrCreate(
            ['name' => 'Proof of Concept (POC)'],
            ['category' => WorkType::CATEGORY_STAGE]
        );
        WorkType::firstOrCreate(
            ['name' => 'Maintenance & Troubleshooting'],
            ['category' => WorkType::CATEGORY_STAGE]
        );

        // 2a. Bidang teknis untuk pemisahan papan Pekerjaan engineer.
        $this->call(WorkFieldSeeder::class);

        Customer::firstOrCreate(
            ['email' => 'info@telemaju.com'],
            [
                'name' => 'PT Telekomunikasi Maju Jaya',
                'address' => 'Jl. Jendral Sudirman No. 45, Jakarta',
                'phone' => '021-5551234',
            ]
        );

        DocumentCategory::firstOrCreate(['name' => 'Scan BAST']);
        DocumentCategory::firstOrCreate(['name' => 'Quotation / BOQ']);
        DocumentCategory::firstOrCreate(['name' => 'Report Survey']);
        DocumentCategory::firstOrCreate(['name' => 'Report Instalasi']);
        DocumentCategory::firstOrCreate(['name' => 'Dokumen Pendukung']);

        // 2b. Akun WhatsApp Company (WhatsApp Center Marketing)
        $this->call(WhatsappAccountSeeder::class);

        // 3. Data contoh (user per divisi, customer, project, aktivitas)
        $this->call(SampleDataSeeder::class);

        // 4. Akun karyawan riil — TERAKHIR agar role-nya tidak tertimpa migrasi.
        //    Rerun seeder ini untuk memulihkan user yang terhapus tidak sengaja.
        $this->call(CompanyUserSeeder::class);

        // 5. Mapping Sales x PT untuk penomoran & spreadsheet quotation.
        //    Dijalankan setelah user ada agar tautan user_id langsung terisi.
        $this->call(SalesQuotationMappingSeeder::class);
    }
}
