<?php

namespace App\Support;

use App\Models\Proposal;
use App\Models\ProposalItem;
use Illuminate\Support\Facades\URL;

/**
 * Menyusun isi tab Google Sheets untuk satu quotation.
 *
 * Urutan payload mengikuti kontrak `config('quotation_sheets.payload_columns')`:
 * No, Kode Produk, Description, Service Duration, Lead Time, Qty, Unit,
 * Pricelist, Disc, Total Price, Image. Pemetaan ke kolom per PT dilakukan
 * `QuotationSheetLayout`.
 */
final class QuotationSheetPayload
{
    /**
     * Nama tab Google Sheets: pakai nama final yang diisi/diedit user,
     * atau susunan default `{urut 3 digit} - {produk utama} - {customer}`.
     */
    public static function tabName(Proposal $proposal): string
    {
        return self::revisionTabName(
            self::fileName($proposal, 100),
            (int) ($proposal->revision_number ?? 0),
        );
    }

    /**
     * Tab revisi selalu punya nama sendiri dengan penanda R1/R2 setelah
     * nomor urut agar tidak menimpa tab versi sebelumnya.
     */
    public static function revisionTabName(string $name, int $revision): string
    {
        $name = trim($name);
        if ($revision <= 0) {
            return $name;
        }

        $marker = 'R'.$revision;

        if (preg_match('/^(\d{1,6})(?:R\d+)?(\s*-\s*.*)$/iu', $name, $matches)) {
            return $matches[1].$marker.$matches[2];
        }

        if (preg_match('/^(\d{1,6})(?:R\d+)?$/iu', $name, $matches)) {
            return $matches[1].$marker;
        }

        return mb_substr($name.' '.$marker, 0, 150);
    }

    public static function fileName(Proposal $proposal, int $limit = 150): string
    {
        $custom = self::sanitizeFileName(
            (string) ($proposal->custom_file_name ?: $proposal->google_sheet_tab_name ?: ''),
        );

        if ($custom !== '') {
            return mb_substr($custom, 0, $limit);
        }

        return mb_substr(self::defaultFileNameForProposal($proposal), 0, $limit);
    }

    public static function pdfFileName(Proposal $proposal): string
    {
        $name = self::fileName($proposal, 150);
        $name = preg_replace('/\.pdf$/i', '', $name) ?: 'Quotation';

        return $name.'.pdf';
    }

    public static function defaultFileName(
        int $sequence,
        ?string $product,
        ?string $customer,
        int $limit = 100,
    ): string {
        $sequenceText = str_pad((string) max(1, $sequence), 3, '0', STR_PAD_LEFT);

        $parts = array_values(array_filter([
            $sequenceText,
            self::sanitizePart((string) $product, 40) ?: __('Quotation'),
            self::sanitizePart((string) $customer, 50),
        ], fn ($part) => $part !== ''));

        return mb_substr(implode(' - ', $parts), 0, $limit);
    }

    public static function defaultFileNameForProposal(Proposal $proposal, int $limit = 100): string
    {
        $proposal->loadMissing(['items.product', 'lead.customer']);

        $item = $proposal->items
            ->first(fn ($row) => ($row->item_category ?? 'product') !== 'installation')
            ?: $proposal->items->first();

        $product = self::firstLine((string) ($item?->product?->name ?: $item?->description ?: ''));
        $customer = self::firstLine((string) ($proposal->customer
            ?: $proposal->lead?->customer?->name
            ?: ''));

        return self::defaultFileName(
            self::sequenceNumber($proposal),
            $product,
            $customer,
            $limit,
        );
    }

    public static function firstLine(?string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", (string) $value);

        foreach (explode("\n", $value) as $line) {
            $line = trim($line);
            if ($line !== '') {
                return $line;
            }
        }

        return '';
    }

    public static function sanitizeFileName(?string $value): string
    {
        $value = str_replace(["\r\n", "\r", "\t"], ' ', (string) $value);
        // Karakter terlarang Google Sheets: \ / ? * [ ] : dan tanda kutip.
        $value = preg_replace('#[\\\\/:*?"\[\]]#u', ' ', $value) ?? '';
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value, " -\t\n\r\0\x0B");
    }

    private static function sanitizePart(string $value, int $limit): string
    {
        return mb_substr(self::sanitizeFileName(self::firstLine($value)), 0, $limit);
    }

    public static function sequenceNumber(Proposal $proposal): int
    {
        if ((int) $proposal->sequence_number > 0) {
            return (int) $proposal->sequence_number;
        }

        $parsed = self::sequenceFromNumber((string) $proposal->proposal_number);
        if ($parsed) {
            return $parsed;
        }

        try {
            $meta = app(\App\Services\QuotationNumberService::class)->metadata($proposal);

            return max(1, (int) ($meta['sequence_number'] ?? 1));
        } catch (\Throwable) {
            return 1;
        }
    }

    private static function sequenceFromNumber(string $number): ?int
    {
        if (preg_match('/^(\d{1,6})(?:R\d+)?[\/-]/', trim($number), $m)) {
            return (int) $m[1];
        }

        return null;
    }

    /** Nomor induk tanpa penanda revisi (dipakai untuk update baris rekap). */
    public static function rootNumber(string $number): string
    {
        return (string) preg_replace('#(\d{1,6})R\d+#i', '$1', trim($number));
    }

    /**
     * @return array{
     *     item_header:array<int, string>,
     *     blocks:array<int, array<string, mixed>>,
     *     values:array<int, array<int, mixed>>
     * }
     */
    public static function build(Proposal $proposal): array
    {
        $proposal->loadMissing(['items.product', 'items.priceLog.supplier', 'lead.customer', 'salesOwner', 'creator']);
        $options = $proposal->optionTotals();
        $multi = $proposal->isMultiOption();
        $isNti = strtoupper((string) (
            $proposal->letterhead_pt
            ?: $proposal->company_code
            ?: $proposal->lead?->customer?->pt_group
            ?: ''
        )) === 'NTI';

        $itemHeader = [
            'No',
            $proposal->productColumnLabel(),
            'Description',
            $isNti ? 'Service Duration (Months)' : 'Service Duration',
            'Lead Time',
            'Qty',
            'Unit',
            'Price / Pricelist',
            'Disc',
            'Total Price',
        ];

        $blocks = [];
        $values = [$itemHeader];

        foreach ($options as $option) {
            $optionName = $option['english_name'] ?? $option['display_name'] ?? $option['name'];
            $products = $option['items']
                ->reject(fn (ProposalItem $item) => $item->isInstallation())
                ->values();
            $installations = $option['items']
                ->filter(fn (ProposalItem $item) => $item->isInstallation())
                ->values();

            $productRows = [];
            foreach ($products->values() as $rowIndex => $item) {
                $productRows[] = self::itemRow($proposal, $item, $rowIndex + 1);
            }

            $installationRows = [];
            foreach ($installations->values() as $rowIndex => $item) {
                $installationRows[] = self::itemRow($proposal, $item, $rowIndex + 1);
            }

            $rows = array_merge($productRows, $installationRows);

            if ($multi) {
                $values[] = [$optionName];
            }

            $values = array_merge($values, $rows);

            if ($multi) {
                $values[] = ['', '', 'Subtotal '.$optionName, '', '', '', '', '', '', $option['subtotal']];
                $values[] = ['', '', 'Disc', '', '', '', '', '', '', -1 * $option['discount']];
                $values[] = ['', '', 'VAT', '', '', '', '', '', '', $option['tax']];
                if ($option['shipping'] > 0) {
                    $values[] = ['', '', 'Shipping', '', '', '', '', '', '', $option['shipping']];
                }
                $values[] = ['', '', 'Grand Total '.$optionName, '', '', '', '', '', '', $option['grand_total']];
                $values[] = [];
            }

            $blocks[] = array_merge($option, [
                'name' => $option['name'],
                'display_name' => $multi ? $optionName : null,
                'products' => $products,
                'installations' => $installations,
                'product_rows' => $productRows,
                'installation_rows' => $installationRows,
                'rows' => $rows,
            ]);
        }

        return [
            'item_header' => $itemHeader,
            'blocks' => $blocks,
            'values' => $values,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private static function itemRow(Proposal $proposal, ProposalItem $item, int $rowNo): array
    {
        $image = '';

        if ($item->hasProductImage()) {
            try {
                $url = URL::temporarySignedRoute('quotations.item-image', now()->addDays(7), [
                    'proposal' => $proposal->id,
                    'item' => $item->id,
                ]);
                $image = '=IMAGE("'.$url.'")';
            } catch (\Throwable) {
                $image = '';
            }
        }

        $discount = $item->discount_type === 'percent'
            ? rtrim(rtrim(number_format((float) $item->discount_value, 2, ',', '.'), '0'), ',').'%'
            : (float) $item->discount_value;

        $leadTime = $item->lead_time ?: self::stockLeadTime($item);
        $isNti = strtoupper((string) (
            $proposal->letterhead_pt
            ?: $proposal->company_code
            ?: $proposal->lead?->customer?->pt_group
            ?: ''
        )) === 'NTI';
        $serviceDurationMonths = ($isNti && (int) ($item->service_duration_months ?? 0) > 0)
            ? (int) $item->service_duration_months
            : '';

        return [
            $rowNo,
            strtoupper((string) ($item->item_code ?: ($item->scope_of_supply ?: ($item->product?->sku ?: '')))),
            $item->description,
            $serviceDurationMonths,
            $leadTime ?: ($item->isInstallation() ? '-' : ''),
            (float) $item->quantity,
            strtoupper((string) ($item->unit ?: '')),
            (float) $item->unit_price,
            $discount,
            $item->lineTotal(),
            $image,
        ];
    }

    private static function stockLeadTime(ProposalItem $item): ?string
    {
        return match (strtolower((string) $item->stock_status)) {
            'indent' => 'Indent'.($item->stock_eta ? ' '.$item->stock_eta : ''),
            'limited' => 'Ready Limited',
            'ready' => 'Ready Stock',
            default => null,
        };
    }

    /**
     * Baris rekap pusat 6 kolom baku:
     * A TANGGAL, B CUSTOMER, C SALES, D NO. QUOTATION, E KEBUTUHAN, F CATATAN.
     *
     * @return array<int, mixed>
     */
    public static function recapValues(Proposal $proposal): array
    {
        $proposal->loadMissing(['items']);
        $sales = $proposal->ownerUser();
        $need = $proposal->project_description
            ?: $proposal->notes
            ?: $proposal->items->first()?->description
            ?: '-';
        $revision = (int) ($proposal->revision_number ?? 0);

        return [
            $proposal->proposal_date?->format('d/m/Y') ?: now()->format('d/m/Y'),
            $proposal->customer ?: '-',
            $sales?->name ?: '-',
            $proposal->proposal_number,
            mb_substr(trim((string) $need), 0, 500),
            trim(implode(' · ', array_filter([
                $proposal->typeLabel(),
                $revision > 0 ? __('Revision :r', ['r' => 'R'.$revision]) : null,
                $proposal->status ?: null,
            ]))),
        ];
    }
}
