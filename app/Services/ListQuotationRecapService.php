<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Google\Service\Sheets;
use Google\Service\Sheets\AddSheetRequest;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\ClearValuesRequest;
use Google\Service\Sheets\DuplicateSheetRequest;
use Google\Service\Sheets\Request as SheetsRequest;
use Google\Service\Sheets\SheetProperties;
use Google\Service\Sheets\ValueRange;
use RuntimeException;

/**
 * Helper file rekap pusat "List Quotation".
 *
 * Struktur baku 6 kolom: A TANGGAL, B CUSTOMER, C SALES, D NO. QUOTATION,
 * E KEBUTUHAN, F CATATAN. Setiap bulan punya tab sendiri (mis. "Desember
 * 2026"). Jika tab bulan berjalan belum ada, tab bulan sebelumnya diduplikasi
 * lalu baris datanya dibersihkan agar format kolom tetap sama.
 */
class ListQuotationRecapService
{
    public const HEADERS = ['TANGGAL', 'CUSTOMER', 'SALES', 'NO. QUOTATION', 'KEBUTUHAN', 'CATATAN'];

    private const MONTHS_ID = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const MONTHS_EN = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];

    /** Nama tab bulan berjalan dalam format Indonesia dan Inggris. */
    public static function monthTabNames(CarbonInterface $date): array
    {
        $month = (int) $date->month;
        $year = (int) $date->year;

        return [
            self::MONTHS_ID[$month].' '.$year,
            self::MONTHS_EN[$month].' '.$year,
        ];
    }

    /** Nama tab yang dibuat bila belum ada (default Indonesia). */
    public static function canonicalMonthTab(CarbonInterface $date): string
    {
        return self::MONTHS_ID[(int) $date->month].' '.$date->year;
    }

    /**
     * Cari tab bulan tertentu tanpa peduli huruf besar/kecil dan bahasa.
     *
     * @param  array<int, string>  $tabs
     */
    public static function findMonthTab(array $tabs, CarbonInterface $date): ?string
    {
        $wanted = array_map(fn (string $name) => self::normalizeTabName($name), self::monthTabNames($date));

        foreach ($tabs as $title) {
            if (in_array(self::normalizeTabName((string) $title), $wanted, true)) {
                return (string) $title;
            }
        }

        return null;
    }

    /** @param  array<int, string>  $tabs */
    public static function findPreviousMonthTab(array $tabs, CarbonInterface $date): ?string
    {
        return self::findMonthTab($tabs, $date->copy()->subMonthNoOverflow());
    }

    /** Apakah judul tab berpola "<Nama Bulan> <Tahun>" (ID/EN). */
    public static function isMonthTab(string $title): bool
    {
        $months = array_merge(array_values(self::MONTHS_ID), array_values(self::MONTHS_EN));
        $pattern = '/^('.implode('|', array_map(fn (string $m) => preg_quote($m, '/'), $months)).')\s+\d{4}$/iu';

        return (bool) preg_match($pattern, trim($title));
    }

    /**
     * Pastikan tab bulan berjalan tersedia. Bila belum ada:
     *  - duplikasi tab bulan sebelumnya lalu kosongkan baris data (A2:F), atau
     *  - buat tab baru + tulis header baku bila belum ada tab bulan sebelumnya.
     */
    public function ensureCurrentMonthTab(Sheets $sheets, string $spreadsheetId, ?CarbonInterface $date = null): string
    {
        $date ??= now();
        $tabs = $this->tabs($sheets, $spreadsheetId);
        $existing = self::findMonthTab(array_column($tabs, 'title'), $date);
        if ($existing !== null) {
            return $existing;
        }

        $target = self::canonicalMonthTab($date);
        $previous = self::findPreviousMonthTab(array_column($tabs, 'title'), $date);
        $previousSheet = $previous !== null
            ? collect($tabs)->firstWhere('title', $previous)
            : null;

        if ($previousSheet) {
            $request = new SheetsRequest([
                'duplicateSheet' => new DuplicateSheetRequest([
                    'sourceSheetId' => $previousSheet['id'],
                    'insertSheetIndex' => count($tabs),
                    'newSheetName' => $target,
                ]),
            ]);
            $sheets->spreadsheets->batchUpdate(
                $spreadsheetId,
                new BatchUpdateSpreadsheetRequest(['requests' => [$request]])
            );

            $sheets->spreadsheets_values->clear(
                $spreadsheetId,
                $this->a1Range($target, 'A2:F'),
                new ClearValuesRequest()
            );
        } else {
            $request = new SheetsRequest([
                'addSheet' => new AddSheetRequest([
                    'properties' => new SheetProperties(['title' => $target]),
                ]),
            ]);
            $sheets->spreadsheets->batchUpdate(
                $spreadsheetId,
                new BatchUpdateSpreadsheetRequest(['requests' => [$request]])
            );
        }

        // Header selalu disegarkan supaya urutan 6 kolom tidak bergeser.
        $sheets->spreadsheets_values->update(
            $spreadsheetId,
            $this->a1Range($target, 'A1:F1'),
            new ValueRange(['values' => [self::HEADERS]]),
            ['valueInputOption' => 'RAW']
        );

        return $target;
    }

    /**
     * Tambahkan satu baris rekap ke tab bulan berjalan.
     *
     * @param  array<int, mixed>  $values  6 nilai sesuai urutan HEADERS
     */
    public function appendRow(
        Sheets $sheets,
        string $spreadsheetId,
        array $values,
        ?CarbonInterface $date = null,
        ?string $tabName = null,
    ): string {
        if (count($values) !== count(self::HEADERS)) {
            throw new RuntimeException(__('Recap row must contain exactly :count columns.', [
                'count' => count(self::HEADERS),
            ]));
        }

        $tab = $tabName ?: $this->ensureCurrentMonthTab($sheets, $spreadsheetId, $date);

        $sheets->spreadsheets_values->append(
            $spreadsheetId,
            $this->a1Range($tab, 'A:F'),
            new ValueRange(['values' => [array_values($values)]]),
            ['valueInputOption' => 'USER_ENTERED', 'insertDataOption' => 'INSERT_ROWS']
        );

        return $tab;
    }

    /**
     * @return array<int, array{id:int, title:string, index:int|null}>
     */
    public function tabs(Sheets $sheets, string $spreadsheetId): array
    {
        $spreadsheet = $sheets->spreadsheets->get($spreadsheetId, [
            'fields' => 'sheets.properties(sheetId,title,index)',
        ]);

        return collect($spreadsheet->getSheets() ?? [])
            ->map(function ($sheet) {
                $properties = $sheet->getProperties();

                return [
                    'id' => (int) $properties->getSheetId(),
                    'title' => (string) $properties->getTitle(),
                    'index' => $properties->getIndex(),
                ];
            })
            ->values()
            ->all();
    }

    private function a1Range(string $tabTitle, string $cells): string
    {
        return "'".str_replace("'", "''", $tabTitle)."'!".$cells;
    }

    private static function normalizeTabName(string $title): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $title)));
    }
}
