<?php

namespace App\Services;

use App\Models\Proposal;
use App\Models\SalesQuotationMapping;
use App\Models\User;
use RuntimeException;

/**
 * Generator nomor quotation.
 *
 * Pola: `{urut}{R-versi}/{PT}-{INISIAL}/{tahun}`
 *   awal   : 109/NTI-DN/2026
 *   revisi : 109R1/NTI-DN/2026, 109R2/NTI-DN/2026, ...
 *
 * Nomor urut berjalan per PT per tahun. Inisial adalah milik pembuat
 * quotation dan disimpan eksplisit di proposal agar revisi tetap memakai
 * identitas dokumen yang sama.
 */
class QuotationNumberService
{
    /** Nomor untuk quotation baru (revisi = 0). */
    public function generate(string $pt, ?User $creator = null, ?int $year = null, int|User|null $salesOwner = null): string
    {
        return $this->next($pt, $creator, $year, $salesOwner)['proposal_number'];
    }

    /**
     * Nomor + metadata pelacakan untuk quotation baru.
     *
     * @return array{proposal_number:string,sequence_number:int,revision_number:int,company_code:string,quotation_year:int,user_initials:string}
     */
    public function next(string $pt, ?User $creator = null, ?int $year = null, int|User|null $salesOwner = null): array
    {
        $company = $this->companyCode($pt);
        $year = $year ?? (int) now()->year;
        $initials = $this->initialsFor($creator, $company);
        $ownerId = $this->resolveOwnerId($salesOwner)
            ?? $creator?->id
            ?? (auth()->check() ? (int) auth()->id() : null);

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $sequence = $this->nextSequence($company, $year, $ownerId) + $attempt;
            $number = $this->makeNumber($sequence, $company, $initials, $year);

            if (! Proposal::withTrashed()->where('proposal_number', $number)->exists()) {
                return [
                    'proposal_number' => $number,
                    'sequence_number' => $sequence,
                    'revision_number' => 0,
                    'company_code' => $company,
                    'quotation_year' => $year,
                    'user_initials' => $initials,
                ];
            }
        }

        throw new RuntimeException('Failed to generate a unique quotation number.');
    }

    /**
     * Nomor revisi berikutnya untuk satu dokumen. Inisial, PT, tahun, dan
     * nomor urut diambil dari quotation induk supaya nomor tetap satu
     * identitas.
     *
     * @return array{proposal_number:string,sequence_number:int,revision_number:int,company_code:string,quotation_year:int,user_initials:string}
     */
    public function nextRevision(Proposal $parent): array
    {
        $meta = $this->metadata($parent);
        $revision = (int) $parent->revision_number + 1;
        $number = $this->makeNumber(
            $meta['sequence_number'],
            $meta['company_code'],
            $meta['user_initials'],
            $meta['quotation_year'],
            $revision,
        );

        return array_merge($meta, [
            'proposal_number' => $number,
            'revision_number' => $revision,
        ]);
    }

    /**
     * Metadata dokumen dari record lama (sebelum kolom revisi terisi).
     *
     * @return array{sequence_number:int,revision_number:int,company_code:string,quotation_year:int,user_initials:string}
     */
    public function metadata(Proposal $proposal): array
    {
        $company = strtoupper((string) ($proposal->company_code
            ?: $proposal->letterhead_pt
            ?: $proposal->lead?->pt_group
            ?: $proposal->lead?->customer?->pt_group
            ?: 'WANI'));
        $company = $this->companyCode($company);

        $year = (int) ($proposal->quotation_year
            ?: $proposal->proposal_date?->year
            ?: $proposal->created_at?->year
            ?: now()->year);

        $ownerId = $proposal->sales_owner_id
            ?: $proposal->lead?->assigned_to
            ?: $proposal->created_by
            ?: (auth()->check() ? (int) auth()->id() : null);

        $sequence = (int) ($proposal->sequence_number
            ?: $this->sequenceFromNumber((string) $proposal->proposal_number)
            ?: $this->nextSequence($company, $year, $ownerId));

        return [
            'sequence_number' => $sequence,
            'revision_number' => (int) $proposal->revision_number,
            'company_code' => $company,
            'quotation_year' => $year,
            'user_initials' => $proposal->user_initials
                ?: $this->initialsFor($proposal->creator, $company),
        ];
    }

    public function makeNumber(
        int $sequence,
        string $company,
        string $initials,
        int $year,
        int $revision = 0,
    ): string {
        $sequence = str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
        $revisionSuffix = $revision > 0 ? 'R'.$revision : '';
        $company = $this->companyCode($company);
        $initials = $this->initials($initials);

        // Format nomor resmi berbeda per PT (mengikuti template spreadsheet).
        return match ($company) {
            'MGK' => $sequence.$revisionSuffix.'-MGK-'.$initials.'/'.$year,
            'TPS' => $sequence.$revisionSuffix.'-TPS-'.$initials.$year,
            'WANI' => $sequence.$revisionSuffix.'-'.$initials.'-WANI-'.$year,
            default => $sequence.$revisionSuffix.'/'.$company.'-'.$initials.'/'.$year,
        };
    }

    public function nextSequence(string $company, int $year, int|User|null $salesOwner = null): int
    {
        $company = $this->companyCode($company);
        $ownerId = $this->resolveOwnerId($salesOwner)
            ?? (auth()->check() ? (int) auth()->id() : null);

        $query = Proposal::withTrashed()
            ->where('company_code', $company)
            ->where('quotation_year', $year)
            ->where('sales_owner_id', $ownerId);

        $max = (int) (clone $query)->max('sequence_number');

        if ($max > 0) {
            return $max + 1;
        }

        // Cadangan bila migrasi backfill belum sempat berjalan.
        $fallback = (clone $query)
            ->pluck('proposal_number')
            ->map(fn ($number) => $this->sequenceFromNumber((string) $number))
            ->filter()
            ->max();

        return ((int) $fallback) + 1;
    }

    /**
     * Nomor urut berikutnya per Sales x PT x tahun sekaligus untuk form.
     *
     * @return array<string, array<string, int>>
     */
    public function nextSequenceMap(iterable $salesOwnerIds, array $companies, ?int $year = null): array
    {
        $year = $year ?? (int) now()->year;
        $companyCodes = array_values(array_unique(array_map(
            fn ($company) => $this->companyCode((string) $company),
            $companies,
        )));
        $ownerIds = collect($salesOwnerIds)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $map = [];
        foreach ($ownerIds as $ownerId) {
            foreach ($companyCodes as $company) {
                $map[(string) $ownerId][$company] = 1;
            }
        }

        if ($ownerIds === [] || $companyCodes === []) {
            return $map;
        }

        $rows = Proposal::withTrashed()
            ->whereIn('sales_owner_id', $ownerIds)
            ->whereIn('company_code', $companyCodes)
            ->where('quotation_year', $year)
            ->get(['sales_owner_id', 'company_code', 'sequence_number', 'proposal_number']);

        $maxByOwner = [];
        foreach ($rows as $row) {
            $ownerKey = (string) $row->sales_owner_id;
            $company = strtoupper((string) $row->company_code);
            $sequence = (int) $row->sequence_number
                ?: (int) ($this->sequenceFromNumber((string) $row->proposal_number) ?? 0);
            $maxByOwner[$ownerKey][$company] = max($maxByOwner[$ownerKey][$company] ?? 0, $sequence);
        }

        foreach ($map as $ownerKey => $companyMap) {
            foreach (array_keys($companyMap) as $company) {
                $map[$ownerKey][$company] = ($maxByOwner[$ownerKey][$company] ?? 0) + 1;
            }
        }

        return $map;
    }

    public function companyCode(string $pt): string
    {
        $pt = strtoupper(trim($pt));
        $companies = array_keys((array) config('companies', []));

        if ($pt !== '' && in_array($pt, $companies, true)) {
            return $pt;
        }

        return in_array('WANI', $companies, true) ? 'WANI' : ($companies[0] ?? 'WANI');
    }

    private function resolveOwnerId(int|User|null $salesOwner): ?int
    {
        if ($salesOwner instanceof User) {
            return (int) $salesOwner->id;
        }

        return $salesOwner !== null ? (int) $salesOwner : null;
    }

    /**
     * Kode pada nomor quotation adalah `sales_code` milik Sales pemilik klien
     * untuk PT tersebut. Bila mapping belum ada, pakai inisial user sebagai
     * fallback supaya alur lama tetap jalan.
     */
    public function initialsFor(?User $creator, ?string $company = null): string
    {
        if ($creator && filled($company)) {
            $mapping = SalesQuotationMapping::forOwner((int) $creator->id, (string) $company);
            if ($mapping && filled($mapping->sales_code)) {
                return $this->initials((string) $mapping->sales_code);
            }
        }

        return $this->initials($creator?->quotationInitials() ?: 'X');
    }

    private function initials(string $initials): string
    {
        $initials = strtoupper(preg_replace('/[^A-Za-z]/', '', $initials) ?? '');

        return $initials !== '' ? substr($initials, 0, 10) : 'X';
    }

    private function sequenceFromNumber(string $number): ?int
    {
        $number = trim($number);

        $patterns = [
            // NTI: 109R1/NTI-DN/2026 (format lama & baru)
            '#^(\d{1,6})(?:R\d+)?/[A-Z]{2,10}-[A-Z]+/\d{4}$#',
            // MGK: 001R1-MGK-AS/2026
            '#^(\d{1,6})(?:R\d+)?-[A-Z]{2,10}-[A-Z]+/\d{4}$#',
            // TPS: 001R1-TPS-DB2026 (tahun menempel pada kode)
            '#^(\d{1,6})(?:R\d+)?-[A-Z]{2,10}-[A-Z]+\d{4}$#',
            // WANI: 001R1-FL-WANI-2026
            '#^(\d{1,6})(?:R\d+)?-[A-Z]+-[A-Z]{2,10}-\d{4}$#',
            // Format lama lain yang masih tersimpan di data historis.
            '#^[A-Z]{2,10}/(\d{1,6})(?:R\d+)?/[A-Z]+/\d{4}$#',
            '#^[A-Z]+/\d{4}/[^/]+/(\d{1,6})$#i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $number, $m)) {
                return (int) $m[1];
            }
        }

        return null;
    }
}
