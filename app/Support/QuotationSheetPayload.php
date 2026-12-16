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
     * Nama tab aman: `{urut}-{produk utama}-{nama PT customer}`.
     */
    public static function tabName(Proposal $proposal): string
    {
        $proposal->loadMissing(['items.product', 'lead.customer']);

        $sequence = (int) ($proposal->sequence_number
            ?: self::sequenceFromNumber((string) $proposal->proposal_number)
            ?: $proposal->id);

        $item = $proposal->items
            ->first(fn ($row) => ($row->item_category ?? 'product') !== 'installation')
            ?: $proposal->items->first();

        $product = trim((string) ($item?->product?->name ?: $item?->description ?: ''));

        $customer = trim((string) ($proposal->customer
            ?: $proposal->lead?->customer?->name
            ?: ''));

        $parts = array_values(array_filter([
            str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            self::sanitizeTabPart($product, 40) ?: __('Quotation'),
            self::sanitizeTabPart($customer, 50),
        ], fn ($part) => $part !== ''));

        $name = implode('-', $parts);
        $name = trim(preg_replace('/-+/', '-', $name) ?? '', " -\t\n\r\0\x0B");

        return mb_substr($name !== '' ? $name : 'QUOTATION-'.$proposal->id, 0, 100);
    }

    private static function sanitizeTabPart(string $value, int $limit): string
    {
        // Karakter terlarang Google Sheets: \ / ? * [ ] : dan tanda kutip.
        $value = preg_replace('#[\\\\/:*?"\[\]]#', '-', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
        $value = trim($value, " -\t\n\r\0\x0B");

        return mb_substr($value, 0, $limit);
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
        $proposal->loadMissing(['items.product', 'lead.customer', 'salesOwner', 'creator']);
        $options = $proposal->optionTotals();
        $multi = $proposal->isMultiOption();

        $itemHeader = [
            'No',
            $proposal->productColumnLabel(),
            'Description',
            'Service Duration',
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
                'display_name' => $optionName,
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

        return [
            $rowNo,
            $item->item_code ?: ($item->scope_of_supply ?: ($item->product?->sku ?: '')),
            $item->description,
            '',
            $leadTime ?: ($item->isInstallation() ? '-' : ''),
            (float) $item->quantity,
            $item->unit,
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
