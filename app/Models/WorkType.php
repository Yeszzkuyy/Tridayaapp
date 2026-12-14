<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WorkType extends Model
{
    /** Bidang teknis: teknologi yang dikerjakan (CCTV, VoIP, UPS, ...). */
    public const CATEGORY_FIELD = 'field';

    /** Tahapan pekerjaan (survey, instalasi, POC, ...) — bukan bidang. */
    public const CATEGORY_STAGE = 'stage';

    protected $fillable = [
        'name',
        'category',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Hanya bidang teknis, dipakai pemilih Bidang Teknis di papan Pekerjaan
     * engineer. Master Work Type untuk Project tetap memakai semua kategori.
     */
    public function scopeFields(Builder $query): Builder
    {
        return $query->where('category', self::CATEGORY_FIELD);
    }

    /**
     * Hanya tahapan pekerjaan (survey, instalasi, POC, ...). Dipakai dropdown
     * "Jenis Pekerjaan" pada form project supaya bidang teknis tidak tercampur.
     * `$includeId` menjaga nilai lama tetap tampil saat mengedit project lama.
     */
    public function scopeStages(Builder $query, ?int $includeId = null): Builder
    {
        return $query->where(function (Builder $query) use ($includeId) {
            $query->where('category', self::CATEGORY_STAGE);

            if ($includeId !== null) {
                $query->orWhereKey($includeId);
            }
        });
    }

    /**
     * Pilihan untuk form project: hanya Work Type aktif, tetapi Work Type
     * yang sedang dipakai project lama tetap boleh tampil walau nonaktif.
     */
    public function scopeSelectable(Builder $query, ?int $includeInactiveId = null): Builder
    {
        return $query->where(function (Builder $query) use ($includeInactiveId) {
            $query->where('is_active', true);

            if ($includeInactiveId !== null) {
                $query->orWhereKey($includeInactiveId);
            }
        });
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }
}
