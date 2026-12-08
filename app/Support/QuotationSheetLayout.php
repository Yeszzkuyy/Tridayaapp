<?php

namespace App\Support;

use App\Models\Proposal;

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

    public static function productColumnLabel(string $company): string
    {
        return (string) (self::for($company)['product_column_label']
            ?? QuotationHeader::productColumnLabel($company));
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
        $date = $proposal->proposal_date?->format('d/m/Y') ?: now()->format('d/m/Y');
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
