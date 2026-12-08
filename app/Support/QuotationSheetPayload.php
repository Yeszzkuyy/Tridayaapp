<?php

namespace App\Support;

use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Services\QuotationPdfService;
use Illuminate\Support\Facades\URL;

/**
 * Menyusun isi tab Google Sheets untuk satu quotation.
 *
 * Dipisah dari pemanggilan API supaya urutan kolom (termasuk `Disc` setelah
 * `Price` sebelum `Total Price`) dan isi rekap 6 kolom bisa diuji tanpa
 * koneksi Google.
 */
final class QuotationSheetPayload
{
    /**
     * Nama tab aman: `{urut}-{produk utama}-{nama PT customer}`.
     *
     * Contoh: `001-Rittal-PT Indimas Karya Lestari`. Nama tab sengaja
     * berbeda dari nomor quotation agar Sales mudah mencari file di Google
     * Sheets, sementara nomor resmi tetap memakai format per PT.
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
     * @return array{header:array<int, array<int, mixed>>, item_header:array<int, mixed>, blocks:array<int, array<string, mixed>>, totals:array<int, array<int, mixed>>, values:array<int, array<int, mixed>>}
     */
    public static function build(Proposal $proposal): array
    {
        $proposal->loadMissing(['items.product', 'lead.customer', 'salesOwner', 'creator']);
        $company = app(QuotationPdfService::class);
        $sales = $proposal->ownerUser();
        $options = $proposal->optionTotals();
        $multi = $proposal->isMultiOption();

        $header = [
            ['NO. QUOTATION', $proposal->proposal_number, '', '', 'DATE', $proposal->proposal_date?->format('d/m/Y') ?: '-', '', 'TYPE', $proposal->typeLabel()],
            ['CUSTOMER', $proposal->customer ?: '-', '', '', 'SALES', $sales?->name ?: '-', '', 'COMPANY', $company->companyCode($proposal)],
            ['ADDRESS', $proposal->customer_address ?: '-'],
            ['CONTACT', trim(implode(' · ', array_filter([$proposal->contact_name, $proposal->contact_phone, $proposal->contact_email]))) ?: '-'],
            ['PROJECT', $proposal->project_description ?: ($proposal->notes ?: '-')],
            ['PAYMENT', $proposal->payment_terms ?: ($proposal->payment_terms_text ?: 'TT in Advance')],
            [],
        ];

        $itemHeader = [
            'No', 'Option', 'Scope of Supply', 'Description', 'Lead Time', 'Qty', 'Unit',
            'Price / Pricelist', 'Disc', 'Total Price', 'Image',
        ];

        $blocks = [];
        $values = array_merge($header, [$itemHeader]);

        foreach ($options as $index => $option) {
            if ($multi) {
                $values[] = [$option['name']];
            }

            $rows = [];
            foreach ($option['items']->values() as $rowIndex => $item) {
                /** @var ProposalItem $item */
                $rows[] = self::itemRow($proposal, $item, $rowIndex + 1, $multi ? $option['name'] : '');
            }

            $subtotalRow = ['', '', '', 'Subtotal '.($multi ? $option['name'] : ''), '', '', '', '', '', $option['subtotal']];
            if ($multi) {
                $values[] = $subtotalRow;
            }
            $values = array_merge($values, $rows);

            if ($multi) {
                $values[] = ['', '', '', 'Disc', '', '', '', '', '', -1 * $option['discount']];
                $values[] = ['', '', '', 'VAT', '', '', '', '', '', $option['tax']];
                if ($option['shipping'] > 0) {
                    $values[] = ['', '', '', 'Shipping', '', '', '', '', '', $option['shipping']];
                }
                $values[] = ['', '', '', 'Grand Total '.$option['name'], '', '', '', '', '', $option['grand_total']];
                $values[] = [];
            }

            $blocks[] = array_merge($option, ['rows' => $rows, 'subtotal_row' => $subtotalRow]);
        }

        $totals = [
            ['', '', '', 'Total Unit', '', '', '', '', '', $proposal->subtotal],
        ];

        if ((float) $proposal->discount > 0) {
            $totals[] = ['', '', '', 'Discount', '', '', '', '', '', -1 * (float) $proposal->discount];
        }

        $taxLabel = 'VAT/PPN'.($proposal->tax_rate !== null ? ' '.rtrim(rtrim(number_format((float) $proposal->tax_rate, 2, ',', '.'), '0'), ',').'%' : '');
        $totals[] = ['', '', '', $taxLabel, '', '', '', '', '', $proposal->tax];

        if ($proposal->effectiveShippingCost() > 0) {
            $totals[] = ['', '', '', 'Shipping', '', '', '', '', '', $proposal->effectiveShippingCost()];
        }

        $totals[] = ['', '', '', 'Grand Total', '', '', '', '', '', $proposal->grand_total];

        $values = array_merge($values, [['']], $totals);

        return [
            'header' => $header,
            'item_header' => $itemHeader,
            'blocks' => $blocks,
            'totals' => $totals,
            'values' => $values,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private static function itemRow(Proposal $proposal, ProposalItem $item, int $rowNo, string $optionName): array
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

        return [
            $rowNo,
            $optionName,
            $item->scope_of_supply ?: ($item->product?->sku ?: ''),
            $item->description,
            $item->lead_time ?: '',
            (float) $item->quantity,
            $item->unit,
            (float) $item->unit_price,
            $discount,
            $item->lineTotal(),
            $image,
        ];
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
