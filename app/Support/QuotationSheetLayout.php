<?php

namespace App\Support;

use App\Models\Proposal;

/**
 * Peta koordinat sel quotation di Google Sheets per PT.
 *
 * Semua nilai yang ditulis ke spreadsheet disusun di sini agar service API
 * hanya mengurus transport. Dengan begini tata letak bisa diuji tanpa
 * koneksi Google dan template tiap PT tidak saling menimpa.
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

    /**
     * Jumlah baris item bawaan template (sebelum baris total).
     */
    public static function templateItemRows(string $company): int
    {
        return max(1, (int) (self::for($company)['items']['template_rows'] ?? 10));
    }

    /**
     * Sel header/info customer yang harus diisi, tanpa menyentuh label
     * template yang sudah tercetak.
     *
     * @return array<string, mixed> peta `A1` => nilai
     */
    public static function valueCells(Proposal $proposal, string $company): array
    {
        $layout = self::for($company);
        $cells = (array) ($layout['cells'] ?? []);
        $prefix = (string) ($layout['number_prefix'] ?? '');
        $sales = $proposal->ownerUser();

        $values = [
            'number' => $prefix.$proposal->proposal_number,
            'date' => $proposal->proposal_date?->format('d/m/Y') ?: now()->format('d/m/Y'),
            'type' => $proposal->typeLabel(),
            'customer' => $proposal->customer ?: '-',
            'sales' => $sales?->name ?: '-',
            'address' => $proposal->customer_address ?: '-',
            'contact' => trim(implode(' · ', array_filter([
                $proposal->contact_name,
                $proposal->contact_phone,
                $proposal->contact_email,
            ]))) ?: '-',
            'project' => $proposal->project_description ?: ($proposal->notes ?: '-'),
            'payment' => $proposal->payment_terms
                ?: ($proposal->payment_terms_text ?: 'TT in Advance'),
        ];

        $result = [];
        foreach ($values as $key => $value) {
            if (! empty($cells[$key])) {
                $result[$cells[$key]] = $value;
            }
        }

        return $result;
    }

    /**
     * Sel total yang sudah digeser bila ada baris item tambahan.
     *
     * @return array<string, mixed> peta `J19` => nilai
     */
    public static function totalCells(Proposal $proposal, string $company, int $extraRows = 0): array
    {
        $layout = self::for($company);
        $totals = (array) ($layout['totals'] ?? []);
        $values = [
            'subtotal' => $proposal->subtotal,
            'discount' => (float) $proposal->discount > 0 ? -1 * (float) $proposal->discount : 0,
            'vat' => $proposal->tax,
            'shipping' => $proposal->effectiveShippingCost(),
            'grand_total' => $proposal->grand_total,
        ];

        $result = [];
        foreach ($values as $key => $value) {
            $cell = $totals[$key] ?? null;
            if (! is_array($cell) || empty($cell['row']) || empty($cell['column'])) {
                continue;
            }

            $row = (int) $cell['row'] + max(0, $extraRows);
            $result[$cell['column'].$row] = $value;
        }

        return $result;
    }

    /**
     * Baris item yang ditulis ke kolom template, dipetakan dari payload baku.
     *
     * @param  array<int, array<int, mixed>>  $itemRows
     * @return array<int, array<string, mixed>> daftar `['A9' => nilai, ...]`
     */
    public static function itemRowCells(array $itemRows, string $company): array
    {
        $layout = self::for($company);
        $startRow = (int) ($layout['items']['start_row'] ?? 9);
        $columns = (array) ($layout['items']['columns'] ?? []);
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

    public static function itemsStartRow(string $company): int
    {
        return (int) (self::for($company)['items']['start_row'] ?? 9);
    }

    public static function totalsStartRow(string $company): int
    {
        $layout = self::for($company);

        return (int) ($layout['totals']['subtotal']['row'] ?? ($layout['signature_row'] ?? 20));
    }

    /**
     * Berapa baris baru yang perlu disisipkan agar item tidak menabrak total.
     */
    public static function extraRowsNeeded(int $itemCount, string $company): int
    {
        return max(0, $itemCount - self::templateItemRows($company));
    }
}
