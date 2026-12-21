<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            'Cisco' => ['NTI', 'WANI'],
            'Logitech' => ['NTI'],
            'Yealink' => [],
            'Yeastar' => [],
            'Hikvision' => [],
            'Maxhub' => ['NTI'],
            'Saramonic' => ['NTI'],
            'Shure' => ['NTI'],
            'Vissonic' => ['NTI'],
            'Huawei' => ['NTI'],
            'Synology' => [],
            'Eaton' => [],
            'APC' => [],
            'Dell' => [],
            'Rittal' => [],
        ];

        foreach ($brands as $name => $companyCodes) {
            $brand = Brand::firstOrCreate(
                ['name' => $name],
                [
                    'slug' => Str::slug($name),
                    'is_active' => true,
                ]
            );

            if (blank($brand->slug)) {
                $brand->update(['slug' => Str::slug($name)]);
            }

            foreach ($companyCodes as $companyCode) {
                DB::table('brand_company')->insertOrIgnore([
                    'brand_id' => $brand->id,
                    'company_code' => $companyCode,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
