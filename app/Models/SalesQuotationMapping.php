<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Pemetaan Sales (pemilik klien) x PT ke kode penomoran dan spreadsheet
 * quotation. Baris `company_code = ALL` adalah file rekap pusat
 * "List Quotation" yang dipakai lintas PT.
 */
class SalesQuotationMapping extends Model
{
    public const COMPANY_CODES = ['NTI', 'MGK', 'TPS', 'WANI', 'ALL'];

    protected $fillable = [
        'user_id',
        'sales_name',
        'company_code',
        'sales_code',
        'spreadsheet_title',
        'spreadsheet_id',
        'template_tab_name',
        'is_active',
        'last_tested_at',
        'last_test_status',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_tested_at' => 'datetime',
    ];

    public const TEST_STATUS_SUCCESS = 'success';

    public const TEST_STATUS_FAILED = 'failed';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForCompany($query, string $companyCode)
    {
        return $query->where('company_code', strtoupper(trim($companyCode)));
    }

    /**
     * Cari mapping berdasarkan Sales pemilik klien + PT.
     *
     * Baris yang belum ditautkan Admin tetap bisa dipakai selama nama Sales
     * cocok (exact/prefix/mengandung). Ini menjaga penomoran tetap benar
     * walaupun seeder belum menemukan user saat mapping dibuat.
     */
    public static function forOwner(?int $userId, string $companyCode): ?self
    {
        $companyCode = strtoupper(trim($companyCode));
        if ($companyCode === '' || $companyCode === 'ALL') {
            return null;
        }

        $base = static::query()->active()->forCompany($companyCode);

        if ($userId) {
            $linked = (clone $base)->where('user_id', $userId)->first();
            if ($linked) {
                return $linked;
            }

            $user = User::query()->find($userId);
            if (! $user) {
                return null;
            }

            $needle = self::normalizeName((string) $user->name);
            $candidates = (clone $base)->whereNull('user_id')->get();

            $exact = $candidates->first(fn (self $mapping) => self::normalizeName($mapping->sales_name) === $needle);
            if ($exact) {
                return $exact;
            }

            $prefix = $candidates->first(function (self $mapping) use ($needle) {
                $candidate = self::normalizeName($mapping->sales_name);

                return $candidate !== '' && str_starts_with($needle, $candidate);
            });
            if ($prefix) {
                return $prefix;
            }

            $contains = $candidates->first(function (self $mapping) use ($needle) {
                $candidate = self::normalizeName($mapping->sales_name);

                return $candidate !== '' && str_contains($needle, $candidate);
            });
            if ($contains) {
                return $contains;
            }

            $best = null;
            $bestScore = 0.0;
            foreach ($candidates as $mapping) {
                $candidate = self::normalizeName($mapping->sales_name);
                if ($candidate === '') {
                    continue;
                }

                similar_text($needle, $candidate, $score);
                if ($score > $bestScore) {
                    $best = $mapping;
                    $bestScore = $score;
                }
            }

            if ($best && $bestScore >= 82.0) {
                return $best;
            }
        }

        return null;
    }

    public static function recapMapping(): ?self
    {
        return static::query()
            ->active()
            ->forCompany('ALL')
            ->where('sales_code', 'RECAP')
            ->first();
    }

    /**
     * Mapping untuk sebuah quotation: Sales pemilik klien x PT quotation.
     * Dipakai saat menulis nomor/rekap ke spreadsheet (bukan user pembuat
     * yang kebetulan Inside Sales).
     */
    public static function forProposal(Proposal $proposal): ?self
    {
        $ownerId = (int) ($proposal->sales_owner_id
            ?: $proposal->lead?->assigned_to
            ?: $proposal->leadTask?->created_by
            ?: $proposal->created_by);

        $company = strtoupper((string) ($proposal->company_code
            ?: $proposal->letterhead_pt
            ?: $proposal->lead?->pt_group
            ?: $proposal->lead?->customer?->pt_group
            ?: 'WANI'));

        return static::forOwner($ownerId ?: null, $company);
    }

    public static function normalizeName(string $name): string
    {
        return Str::of($name)
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/u', ' ')
            ->squish()
            ->toString();
    }

    public function companyLabel(): string
    {
        return $this->company_code === 'ALL' ? __('All Companies (Recap)') : $this->company_code;
    }
}
