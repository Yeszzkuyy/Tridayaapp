<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Brand extends Model
{
    public const COMPANY_CODES = ['NTI', 'MGK', 'TPS', 'WANI'];

    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Brand $brand): void {
            $brand->name = trim((string) $brand->name);
            if (blank($brand->slug)) {
                $brand->slug = Str::slug($brand->name);
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForCompany($query, string $companyCode)
    {
        $code = strtoupper(trim($companyCode));

        return $query->whereIn('id', function ($sub) use ($code) {
            $sub->select('brand_id')
                ->from('brand_company')
                ->where('company_code', $code);
        });
    }

    /** Kode PT yang menjadi partner brand ini. */
    public function companyCodes(): array
    {
        return DB::table('brand_company')
            ->where('brand_id', $this->getKey())
            ->orderBy('company_code')
            ->pluck('company_code')
            ->all();
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'brand', 'name');
    }
}
