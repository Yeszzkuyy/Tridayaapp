<?php

namespace App\Support;

use App\Models\Proposal;
use App\Models\ProposalItem;

/**
 * Peta koordinat sel quotation di Google Sheets per PT.
 *
 * Semua nilai yang ditulis ke spreadsheet disusun di sini agar service API
 * hanya mengurus transport. Header memakai label yang sudah tercetak di
 * template; aplikasi hanya menempelkan nilai setelah tanda titik dua.
 */
final class QuotationSheetLayout
{
    public const DEFAULT_COMPANY = 'NTI';

    /** @return array<string, mixed> */
    public static function for(string $company): array
    {
        $company = strtoupper(trim($company));
        $companies = (array) config('quotation_sheets.companies', []);

        if (isset($companies[$company])) {
            return $companies[$company];
        }

        if (isset($companies[self::DEFAULT_COMPANY])) {
            return $companies[self::DEFAULT_COMPANY];
        }

        return $companies !== [] ? reset($companies) : [];
    }

    public static function templateTab(string $company): string
    {
        return (string) (self::for($company)['template_tab'] ?? 'TEMPLATE');
    }

    /** Jumlah baris item bawaan template (sebelum baris PROFESSIONAL SERVICES). */
    public static function templateItemRows(string $company): int
    {
        return 1;
    }

    public static function itemsStartRow(string $company): int
    {
        return (int) (self::for($company)['items']['start_row'] ?? 13);
    }

    /** Baris label PROFESSIONAL SERVICES pada template kosong. */
    public static function professionalServicesRow(string $company): int
    {
        return self::itemsStartRow($company) + 1;
    }

    /** Baris item instalasi pertama pada template kosong. */
    public static function installationStartRow(string $company): int
    {
        return self::professionalServicesRow($company) + 1;
    }

    public static function discColumn(string $company): ?string
    {
        return self::for($company)['disc_column'] ?? null;
    }

    public static function serviceDurationColumn(string $company): ?string
    {
        return self::for($company)['service_duration_column'] ?? null;
    }

    /** @return array{row:int, column:string}|null */
    public static function shippingCell(string $company): ?array
    {
        $shipping = self::for($company)['shipping'] ?? null;

        return is_array($shipping) ? $shipping : null;
    }

    /** @return array{header_row:int, grand_total_row:int}|null */
    public static function optionBlock(string $company): ?array
    {
        $block = self::for($company)['option_block'] ?? null;

        return is_array($block) ? $block : null;
    }

    /** @return array<string, string> */
    public static function itemColumns(string $company): array
    {
        return (array) (self::for($company)['items']['columns'] ?? []);
    }

    /** @return array<int, string> sel Company/Organization & Subject/Project yang wajib Bold. */
    public static function boldCells(string $company): array
    {
        $bold = (array) (self::for($company)['bold_cells'] ?? []);
        if ($bold !== []) {
            return array_values(array_map(fn ($cell) => strtoupper((string) $cell), $bold));
        }

        $cells = (array) (self::for($company)['cells'] ?? []);

        return array_values(array_filter([
            $cells['customer'] ?? null,
            $cells['project'] ?? null,
        ], fn ($cell) => filled($cell)));
    }

    public static function dateCell(string $company): ?string
    {
        $cell = self::for($company)['cells']['date'] ?? null;

        return filled($cell) ? strtoupper((string) $cell) : null;
    }

    /**
     * Area export PDF hanya tabel penawaran kiri sampai blok TTD/rekening;
     * kolom perhitungan proyek di sisi kanan tidak ikut.
     */
    public static function exportLastColumn(string $company): string
    {
        $columns = self::itemColumns($company);

        return strtoupper((string) ($columns['total'] ?? 'L'));
    }

    public static function exportRange(string $company, int $endRow = 200): string
    {
        return 'A1:'.self::exportLastColumn($company).max(1, $endRow);
    }

    public static function productColumnLabel(string $company): string
    {
        return (string) (self::for($company)['product_column_label']
            ?? QuotationHeader::productColumnLabel($company));
    }

    /** @return array<string, mixed> */
    public static function projectCalc(string $company): array
    {
        $calc = self::for($company)['project_calc'] ?? [];

        return is_array($calc) ? $calc : [];
    }

    /** @return array<string, string> */
    public static function projectColumns(string $company): array
    {
        return (array) (self::projectCalc($company)['columns'] ?? []);
    }

    /**
     * Kolom perhitungan proyek di sisi kanan (Qty, MSRP, Buying Price,
     * subtotal, dan margin) untuk satu baris item.
     *
     * @return array<string, mixed> peta `Q13` => nilai/rumus
     */
    public static function projectCalcRowCells(
        ProposalItem $item,
        int $row,
        string $company,
        ?array $columns = null,
        ?string $profitBasis = null,
    ): array {
        $columns = $columns ?: self::projectColumns($company);
        $profitBasis ??= (string) (self::projectCalc($company)['profit_basis'] ?? 'left_total');
        if ($columns === []) {
            return [];
        }

        $itemCode = strtoupper((string) ($item->item_code
            ?: $item->scope_of_supply
            ?: $item->product?->sku
            ?: ''));
        $supplier = trim((string) ($item->priceLog?->supplier?->name ?? ''));
        $buyingPrice = (float) (($item->buying_price ?? 0) > 0
            ? $item->buying_price
            : ($item->unit_cost ?? 0));

        $qtyCol = $columns['qty'] ?? null;
        $msrpCol = $columns['msrp'] ?? null;
        $buyCol = $columns['buying_price'] ?? null;
        if (! $qtyCol || ! $msrpCol || ! $buyCol) {
            return [];
        }

        $cells = [
            ($columns['supplier'] ?? '').$row => $supplier,
            ($columns['item_code'] ?? '').$row => $itemCode,
            $qtyCol.$row => (float) $item->quantity,
            $msrpCol.$row => (float) $item->unit_price,
        ];

        if (! empty($columns['msrp_subtotal'])) {
            $cells[$columns['msrp_subtotal'].$row] = '='.$qtyCol.$row.'*'.$msrpCol.$row;
        }
        if (! empty($columns['margin_percent'])) {
            $cells[$columns['margin_percent'].$row] = '=('.$msrpCol.$row.'-'.$buyCol.$row.')/'.$msrpCol.$row;
        }

        $cells[$buyCol.$row] = $buyingPrice;

        if (! empty($columns['buying_subtotal'])) {
            $cells[$columns['buying_subtotal'].$row] = '='.$buyCol.$row.'*'.$qtyCol.$row;
        }

        $buySubtotalCol = $columns['buying_subtotal'] ?? null;
        if ($buySubtotalCol) {
            if ($profitBasis === 'msrp_subtotal'
                && ! empty($columns['msrp_subtotal'])) {
                $basisCol = $columns['msrp_subtotal'];
            } else {
                $basisCol = self::itemColumns($company)['total'] ?? ($columns['msrp_subtotal'] ?? null);
            }

            if ($basisCol) {
                if (! empty($columns['profit_percent'])) {
                    $cells[$columns['profit_percent'].$row] = '=('.$basisCol.$row.'-'.$buySubtotalCol.$row.')/'.$basisCol.$row;
                }
                if (! empty($columns['profit_value'])) {
                    $cells[$columns['profit_value'].$row] = '='.$basisCol.$row.'-'.$buySubtotalCol.$row;
                }
            }
        }

        return $cells;
    }

    /**
     * Deteksi baris header & item pertama dari isi tab template (menangani
     * template yang punya baris judul section sebelum item pertama).
     *
     * @param  array<int, array<int, mixed>>  $values
     * @return array{header_row:?int, start_row:?int}
     */
    public static function detectTemplateRows(array $values, string $company): array
    {
        $columns = self::itemColumns($company);
        $noIdx = self::columnIndex((string) ($columns['no'] ?? 'B'));
        $codeIdx = self::columnIndex((string) ($columns['item_code'] ?? 'C'));
        $descIdx = self::columnIndex((string) ($columns['description'] ?? 'E'));
        $headerRow = null;

        foreach ($values as $index => $row) {
            $no = strtolower(trim((string) ($row[$noIdx] ?? '')));
            $desc = strtolower((string) ($row[$descIdx] ?? ''));
            if ($no === 'no' && str_contains($desc, 'description')) {
                $headerRow = $index + 1;

                break;
            }
        }

        if ($headerRow === null) {
            return ['header_row' => null, 'start_row' => null];
        }

        $startRow = null;
        $last = min(count($values), $headerRow + 12);
        for ($i = $headerRow; $i < $last; $i++) {
            $row = $values[$i] ?? [];
            $no = trim((string) ($row[$noIdx] ?? ''));
            $code = trim((string) ($row[$codeIdx] ?? ''));
            $desc = trim((string) ($row[$descIdx] ?? ''));
            if ($no !== '' && is_numeric($no) && ($code !== '' || $desc !== '')) {
                $startRow = $i + 1;

                break;
            }
        }

        $headerValues = (array) ($values[$headerRow - 1] ?? []);

        return [
            'header_row' => $headerRow,
            'start_row' => $startRow,
            'project_columns' => self::detectProjectColumns($headerValues, $company),
        ];
    }

    /**
     * Deteksi kolom perhitungan proyek dari label header tab template.
     *
     * @param  array<int, mixed>  $headerValues
     * @return array<string, string>
     */
    public static function detectProjectColumns(array $headerValues, string $company): array
    {
        $leftIndexes = array_values(array_filter(array_map(
            fn ($col) => self::columnIndex((string) $col),
            array_values(self::itemColumns($company)),
        ), fn ($index) => $index >= 0));
        $startIndex = ($leftIndexes !== [] ? max($leftIndexes) : 10) + 1;
        $columns = [];
        $buyingSeen = false;

        foreach ($headerValues as $index => $value) {
            if ($index < $startIndex) {
                continue;
            }

            $label = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $value) ?? ''));
            if ($label === '') {
                continue;
            }

            $letter = self::columnLetter($index);
            if ($label === 'SUPPLIER' && ! isset($columns['supplier'])) {
                $columns['supplier'] = $letter;
            } elseif (in_array($label, ['PN/ITEM', 'PN / ITEM'], true) && ! isset($columns['item_code'])) {
                $columns['item_code'] = $letter;
            } elseif ($label === 'QTY' && ! isset($columns['qty'])) {
                $columns['qty'] = $letter;
            } elseif ($label === 'MSRP' && ! isset($columns['msrp'])) {
                $columns['msrp'] = $letter;
            } elseif ($label === 'SUBTOTAL') {
                if (! isset($columns['msrp_subtotal'])) {
                    $columns['msrp_subtotal'] = $letter;
                } elseif ($buyingSeen && ! isset($columns['buying_subtotal'])) {
                    $columns['buying_subtotal'] = $letter;
                }
            } elseif (in_array($label, ['DISC %', 'DISC%'], true) && ! isset($columns['margin_percent'])) {
                $columns['margin_percent'] = $letter;
            } elseif (in_array($label, ['BUYING PRICE', 'HARGA BELI'], true) && ! isset($columns['buying_price'])) {
                $columns['buying_price'] = $letter;
                $buyingSeen = true;
            } elseif (in_array($label, ['IN %', 'IN%'], true) && ! isset($columns['profit_percent'])) {
                $columns['profit_percent'] = $letter;
            } elseif (in_array($label, ['IN VALUE', 'INVALUE'], true) && ! isset($columns['profit_value'])) {
                $columns['profit_value'] = $letter;
            }
        }

        $required = ['supplier', 'item_code', 'qty', 'msrp', 'msrp_subtotal', 'margin_percent', 'buying_price', 'buying_subtotal', 'profit_percent', 'profit_value'];

        return collect($required)->every(fn ($key) => isset($columns[$key])) ? $columns : [];
    }

    private static function columnLetter(int $index): string
    {
        $letters = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $index = intdiv($index - 1, 26);
        }

        return $letters;
    }

    private static function columnIndex(string $letters): int
    {
        $letters = strtoupper(trim($letters));
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * Sel header/info yang harus diisi, tanpa menyentuh label template yang
     * sudah tercetak.
     *
     * @return array<string, string> peta `A1` => nilai
     */
    public static function headerCells(Proposal $proposal, string $company): array
    {
        $layout = self::for($company);
        $cells = (array) ($layout['cells'] ?? []);
        $company = strtoupper(trim($company));
        $sales = $proposal->ownerUser();
        $date = $proposal->proposal_date?->format('d F Y') ?: now()->format('d F Y');
        $delivery = $proposal->delivery_terms
            ?: QuotationHeader::deliveryTime($proposal->items);
        $customer = $proposal->customer ?: '-';
        $address = $proposal->customer_address ?: '-';
        $contact = $proposal->contact_name ?: '-';
        $email = $proposal->contact_email ?: '-';
        $phone = $proposal->contact_phone ?: '-';
        $project = $proposal->project_description ?: ($proposal->notes ?: '-');
        $payment = QuotationHeader::PAYMENT;

        $values = match ($company) {
            'NTI' => [
                'number' => 'No. Quotation : '.$proposal->proposal_number,
                'date' => 'Quotation Date : '.$date,
                'delivery' => 'Delivery Time : '.$delivery,
                'customer' => ': '.$customer,
                'address' => ': '.$address,
                'contact' => ': '.$contact,
                'email' => ': '.$email,
                'phone' => ': '.$phone,
                'project' => ': '.$project,
                'sales' => ': '.($sales?->name ?: '-'),
                'sales_email' => ': '.($sales?->email ?: '-'),
                'sales_phone' => ': '.($sales?->phone ?: '-'),
                'payment' => ': '.$payment,
                'currency' => ': IDR',
            ],
            'MGK' => [
                'number' => 'No. '.$proposal->proposal_number,
                'customer' => ': '.$customer,
                'address' => ': '.$address,
                'contact' => ': '.$contact,
                'email' => ': '.$email,
                'phone' => ': '.$phone,
                'project' => ': '.$project,
                'date' => ': '.$date,
                'delivery' => ': '.$delivery,
                'payment' => ': '.$payment,
                'currency' => ': IDR',
            ],
            'TPS' => [
                'customer' => ': '.$customer,
                'address' => ': '.$address,
                'contact' => ': '.$contact,
                'phone' => ': '.$phone,
                'email' => ': '.$email,
                'project' => ': '.$project,
                'date' => ': '.$date,
                'number' => ': '.$proposal->proposal_number,
                'delivery' => ': '.$delivery,
                'payment' => ': '.$payment,
            ],
            'WANI' => [
                'number' => 'No. : '.$proposal->proposal_number,
                'customer' => ': '.$customer,
                'address' => ': '.$address,
                'contact' => ': '.$contact,
                'email' => ': '.$email,
                'phone' => ': '.$phone,
                'project' => $project,
                'payment' => 'Payment : '.$payment,
                'date' => 'Date : '.$date,
            ],
            default => [],
        };

        $result = [];
        foreach ($values as $key => $value) {
            if (! empty($cells[$key])) {
                $result[$cells[$key]] = $value;
            }
        }

        return $result;
    }

    /**
     * Baris item yang ditulis ke kolom template, dipetakan dari payload baku.
     *
     * @param  array<int, array<int, mixed>>  $itemRows
     * @return array<int, array<string, mixed>> daftar `['B13' => nilai, ...]`
     */
    public static function itemRowCells(array $itemRows, string $company, int $startRow = 0): array
    {
        $startRow = $startRow ?: self::itemsStartRow($company);
        $columns = self::itemColumns($company);
        $payloadColumns = (array) config('quotation_sheets.payload_columns', []);

        $result = [];
        foreach (array_values($itemRows) as $index => $row) {
            $cells = [];
            foreach ($payloadColumns as $payloadIndex => $key) {
                $column = $columns[$key] ?? null;
                if ($column === null) {
                    continue;
                }

                $cells[$column.($startRow + $index)] = $row[$payloadIndex] ?? '';
            }
            $result[] = $cells;
        }

        return $result;
    }

    /** Baris total lama; dipertahankan untuk kompatibilitas pemanggil lama. */
    public static function totalsStartRow(string $company): int
    {
        $block = self::optionBlock($company);

        return (int) ($block['grand_total_row'] ?? (self::installationStartRow($company) + 2));
    }

    public static function extraRowsNeeded(int $itemCount, string $company): int
    {
        return max(0, $itemCount - self::templateItemRows($company));
    }
}
