<?php

namespace App\Support;

use App\Models\ProposalItem;
use Illuminate\Support\Collection;

/**
 * Aturan header quotation yang dipakai bersama oleh form, PDF, dan Sheets:
 * label kolom produk per PT, prefix kode produk, dan Delivery Time otomatis.
 */
final class QuotationHeader
{
    public const PAYMENT = 'TT in Advance';

    public const DEFAULT_DELIVERY_TIME = '3-5 Days';

    /** Prefix resmi kode produk/jasa per PT. */
    public const ITEM_CODE_PREFIXES = [
        'NTI' => 'NTI-',
        'MGK' => 'MGK-',
        'TPS' => 'TPS-',
        'WANI' => 'WAN-',
    ];

    /** Label kolom kode produk per PT (form & PDF). */
    public const PRODUCT_COLUMN_LABELS = [
        'NTI' => "Product's Name",
        'MGK' => 'Product Details',
        'TPS' => 'Item Name',
        'WANI' => 'Scope of Supply',
    ];

    public static function normalizeCompany(?string $company): string
    {
        $company = strtoupper(trim((string) $company));

        return array_key_exists($company, self::ITEM_CODE_PREFIXES) ? $company : 'WANI';
    }

    public static function itemCodePrefix(?string $company): string
    {
        return self::ITEM_CODE_PREFIXES[self::normalizeCompany($company)];
    }

    public static function productColumnLabel(?string $company): string
    {
        return self::PRODUCT_COLUMN_LABELS[self::normalizeCompany($company)];
    }

    /**
     * Pastikan kode memakai prefix PT yang sedang dipakai tanpa menghapus
     * ketikan user. Prefix PT lain dilepas lebih dulu.
     */
    public static function normalizeItemCode(?string $code, ?string $company): ?string
    {
        $code = trim((string) $code);

        if ($code === '') {
            return null;
        }

        foreach (self::ITEM_CODE_PREFIXES as $prefix) {
            if (stripos($code, $prefix) === 0) {
                $code = trim(substr($code, strlen($prefix)));

                break;
            }
        }

        $code = ltrim($code, "- \t\n\r\0\x0B");

        if ($code === '') {
            return null;
        }

        return strtoupper(self::itemCodePrefix($company).$code);
    }

    /**
     * Delivery Time header.
     *
     * - Semua item Ready Stock / Ready Limited / Ready Stock Running (atau
     *   jasa instalasi `-`) => `3-5 Days`.
     * - Ada `Indent 4-6 Weeks` => ambil durasinya saja (`4-6 Weeks`), pilih
     *   durasi terlama bila lebih dari satu.
     *
     * @param  iterable<int, ProposalItem|object>  $items
     */
    public static function deliveryTime(iterable $items): string
    {
        $durations = [];

        foreach ($items as $item) {
            foreach (self::itemLeadTimes($item) as $leadTime) {
                $leadTime = trim((string) $leadTime);

                if ($leadTime === '' || $leadTime === '-') {
                    continue;
                }

                if (preg_match('/^indent\b[\s:\-]*(.*)$/i', $leadTime, $matches)) {
                    $duration = trim($matches[1]);

                    if ($duration !== '') {
                        $durations[] = $duration;
                    }
                }
            }
        }

        if ($durations === []) {
            return self::DEFAULT_DELIVERY_TIME;
        }

        return collect($durations)
            ->sortByDesc(fn (string $duration) => self::durationWeight($duration))
            ->first();
    }

    /**
     * Ambil semua sumber lead time sebuah item: lead_time eksplisit dan
     * kombinasi stock_status + stock_eta dari data lama.
     *
     * @return array<int, string>
     */
    private static function itemLeadTimes(object $item): array
    {
        $values = [trim((string) ($item->lead_time ?? ''))];
        $status = strtolower(trim((string) ($item->stock_status ?? '')));

        if ($status === 'indent') {
            $values[] = 'Indent'.(filled($item->stock_eta ?? null) ? ' '.$item->stock_eta : '');
        } elseif ($status === 'limited') {
            $values[] = 'Ready Limited';
        } elseif ($status === 'ready') {
            $values[] = 'Ready Stock';
        }

        return array_values(array_filter($values, fn ($value) => $value !== ''));
    }

    /** Semakin besar, semakin lama durasinya (untuk memilih yang terlama). */
    private static function durationWeight(string $duration): float
    {
        $numbers = array_map('floatval', preg_match_all('/\d+(?:[.,]\d+)?/', $duration, $matches) ? $matches[0] : []);

        if ($numbers === []) {
            return 0.0;
        }

        return max($numbers);
    }

    /**
     * Kelompokkan item menjadi produk & instalasi untuk form/PDF/Sheets.
     *
     * @param  Collection<int, ProposalItem>  $items
     * @return array{products:Collection<int, ProposalItem>, installations:Collection<int, ProposalItem>}
     */
    public static function splitItems(Collection $items): array
    {
        return [
            'products' => $items->reject(fn (ProposalItem $item) => $item->isInstallation())->values(),
            'installations' => $items->filter(fn (ProposalItem $item) => $item->isInstallation())->values(),
        ];
    }
}
