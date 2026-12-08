<?php

namespace App\Services;

use App\Exceptions\GoogleSheetsNotConnectedException;
use App\Exceptions\GoogleSheetsReconnectRequiredException;
use App\Models\GoogleSheetsSetting;
use App\Models\Proposal;
use App\Models\SalesQuotationMapping;
use App\Support\QuotationSheetLayout;
use App\Support\QuotationSheetPayload;
use Carbon\CarbonInterface;
use Google\Service\Exception;
use Google\Service\Sheets;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\BatchUpdateValuesRequest;
use Google\Service\Sheets\ClearValuesRequest;
use Google\Service\Sheets\CopyPasteRequest;
use Google\Service\Sheets\DimensionProperties;
use Google\Service\Sheets\DimensionRange;
use Google\Service\Sheets\DuplicateSheetRequest;
use Google\Service\Sheets\GridRange;
use Google\Service\Sheets\Request as SheetsRequest;
use Google\Service\Sheets\UpdateDimensionPropertiesRequest;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Akses Google Sheets untuk penomoran & rekap quotation.
 *
 * Semua panggilan API melewati wrapper yang: (1) memakai OAuth client dengan
 * auto-refresh token, (2) mengulang sekali bila Google menolak access token,
 * dan (3) mengubah error teknis menjadi pesan yang bisa dibaca user.
 */
class GoogleSheetsService
{
    public function __construct(
        private GoogleSheetsOAuthService $oauth,
        private ListQuotationRecapService $recap,
    ) {}

    /**
     * Ambil Spreadsheet ID dari URL lengkap atau tempelan ID mentah.
     * URL yang tidak dikenali mengembalikan null agar validasi form bisa
     * menolak sebelum tersimpan (mencegah error 404 "entity not found").
     */
    public static function extractSpreadsheetId(?string $input): ?string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }

        if (preg_match('#/spreadsheets/d/([A-Za-z0-9_-]{20,})#i', $input, $matches)) {
            return $matches[1];
        }

        if (preg_match('/^[A-Za-z0-9_-]{20,}$/', $input)) {
            return $input;
        }

        return null;
    }

    /**
     * Cek file dapat diakses dan tab target tersedia.
     * Baris rekap ALL memakai tab bulan berjalan; bila belum ada, tab akan
     * dibuat otomatis saat rekap pertama sehingga bukan error.
     */
    public function testMapping(SalesQuotationMapping $mapping): string
    {
        $spreadsheetId = trim((string) $mapping->spreadsheet_id);
        if ($spreadsheetId === '') {
            throw new RuntimeException(__('Spreadsheet ID is empty. Paste the spreadsheet URL first.'));
        }

        $info = $this->withSheets(function (Sheets $sheets) use ($spreadsheetId) {
            $spreadsheet = $sheets->spreadsheets->get($spreadsheetId, [
                'fields' => 'properties.title,sheets.properties(title)',
            ]);
            $title = (string) ($spreadsheet->getProperties()?->getTitle() ?: $spreadsheetId);
            $tabs = collect($spreadsheet->getSheets() ?? [])
                ->map(fn ($sheet) => (string) $sheet->getProperties()?->getTitle())
                ->filter()
                ->values()
                ->all();

            return ['title' => $title, 'tabs' => $tabs];
        });

        return $this->verifyMappingTab($mapping, $info);
    }

    /**
     * Validasi tab setelah data spreadsheet berhasil dibaca. Dipisah dari
     * wrapper API supaya pesan "tab tidak ditemukan" tidak diubah menjadi
     * pesan error spreadsheet.
     *
     * @param  array{title:string, tabs:array<int, string>}  $info
     */
    private function verifyMappingTab(SalesQuotationMapping $mapping, array $info): string
    {
        $title = $info['title'];
        $tabs = $info['tabs'];
        $target = trim((string) ($mapping->template_tab_name ?: 'TEMPLATE'));
        $isRecap = $mapping->company_code === 'ALL' || strtoupper($target) === 'CURRENT_MONTH';

        if ($isRecap) {
            $monthTab = ListQuotationRecapService::findMonthTab($tabs, now());
            if ($monthTab !== null) {
                return __('Connected. Spreadsheet ":title" and tab ":tab" are accessible.', [
                    'title' => $title,
                    'tab' => $monthTab,
                ]);
            }

            return __('Connected. Spreadsheet ":title" is accessible. Tab ":tab" will be created automatically when the recap is written.', [
                'title' => $title,
                'tab' => ListQuotationRecapService::canonicalMonthTab(now()),
            ]);
        }

        $found = collect($tabs)->first(
            fn (string $tab) => mb_strtolower($tab) === mb_strtolower($target)
        );

        if ($found === null) {
            throw new RuntimeException(__('Tab ":tab" was not found in ":title". Available tabs: :tabs.', [
                'tab' => $target,
                'title' => $title,
                'tabs' => $tabs !== [] ? implode(', ', $tabs) : __('none'),
            ]));
        }

        return __('Connected. Spreadsheet ":title" and tab ":tab" are accessible.', [
            'title' => $title,
            'tab' => $found,
        ]);
    }

    public function ensureListQuotationMonthTab(string $spreadsheetId, ?CarbonInterface $date = null): string
    {
        return $this->withSheets(fn (Sheets $sheets) => $this->recap->ensureCurrentMonthTab($sheets, $spreadsheetId, $date));
    }

    /**
     * Duplikasi tab TEMPLATE menjadi tab bernama nomor quotation.
     * Bila tab dengan nama tersebut sudah ada (retry simpan), tab itu dipakai
     * ulang agar tidak terjadi error "sheet already exists".
     *
     * @return array{id:int|null, title:string}
     */
    public function duplicateQuotationTab(string $spreadsheetId, string $templateTab, string $newTab): array
    {
        return $this->withSheets(function (Sheets $sheets) use ($spreadsheetId, $templateTab, $newTab) {
            $info = $this->spreadsheetTabs($sheets, $spreadsheetId);
            $existing = collect($info)->first(
                fn (array $tab) => mb_strtolower($tab['title']) === mb_strtolower($newTab)
            );

            if ($existing) {
                return ['id' => $existing['id'], 'title' => $existing['title']];
            }

            $template = collect($info)->first(
                fn (array $tab) => mb_strtolower($tab['title']) === mb_strtolower($templateTab)
            );

            if (! $template) {
                throw new RuntimeException(__('Template tab ":tab" was not found in the spreadsheet. Available tabs: :tabs.', [
                    'tab' => $templateTab,
                    'tabs' => implode(', ', array_column($info, 'title')) ?: __('none'),
                ]));
            }

            $request = new SheetsRequest([
                'duplicateSheet' => new DuplicateSheetRequest([
                    'sourceSheetId' => $template['id'],
                    'insertSheetIndex' => count($info),
                    'newSheetName' => $newTab,
                ]),
            ]);

            $response = $sheets->spreadsheets->batchUpdate(
                $spreadsheetId,
                new BatchUpdateSpreadsheetRequest(['requests' => [$request]])
            );

            $sheetId = null;
            foreach ($response->getReplies() ?? [] as $reply) {
                $properties = $reply->getDuplicateSheet()?->getProperties();
                if ($properties) {
                    $sheetId = (int) $properties->getSheetId();

                    break;
                }
            }

            return ['id' => $sheetId, 'title' => $newTab];
        });
    }

    /**
     * Isi tab quotation mengikuti peta koordinat template per PT.
     *
     * Hanya sel yang menjadi milik aplikasi yang ditulis; label, border,
     * merged cells, lebar kolom, dan kop PT hasil duplikasi dibiarkan utuh.
     * Bila item melebihi baris bawaan template, baris baru disisipkan tepat
     * di atas blok total dengan `inheritFromBefore = true` supaya total dan
     * TTD ikut bergeser tanpa bertumpuk.
     *
     * @param  array<string, mixed>  $payload
     */
    public function fillQuotationTemplate(
        string $spreadsheetId,
        string $tab,
        ?int $sheetId,
        Proposal $proposal,
        string $company,
        array $payload,
    ): void {
        $blocks = array_values($payload['blocks'] ?? []);
        if ($blocks === []) {
            return;
        }

        $startRow = QuotationSheetLayout::itemsStartRow($company);
        $headerRow = (int) (QuotationSheetLayout::optionBlock($company)['header_row'] ?? max(1, $startRow - 1));
        $grandTotalRow = (int) (QuotationSheetLayout::optionBlock($company)['grand_total_row'] ?? ($startRow + 10));
        $includeInstallation = $proposal->hasInstallation();

        $this->withSheets(function (Sheets $sheets) use (
            $spreadsheetId,
            $tab,
            $sheetId,
            $proposal,
            $company,
            $blocks,
            $startRow,
            $headerRow,
            $grandTotalRow,
            $includeInstallation,
        ) {
            $data = [];
            $columnRequests = [];
            $hiddenRows = [];
            $visibleRows = [];

            foreach (QuotationSheetLayout::headerCells($proposal, $company) as $cell => $value) {
                $data[] = $this->singleValue($tab, $cell, $value);
            }

            // ---- Opsi 1 ----
            $first = $blocks[0];
            $products = array_values($first['product_rows'] ?? []);
            $installations = array_values($first['installation_rows'] ?? []);
            $productCount = count($products);
            $installationCount = count($installations);

            [$professionalRow, $installationStart] = $this->layoutItemRows(
                $sheets,
                $spreadsheetId,
                $sheetId,
                $startRow,
                $productCount,
                $installationCount,
            );

            // Baris produk kosong (quotation hanya instalasi) disembunyikan.
            if ($productCount === 0) {
                $hiddenRows[] = [$startRow, $startRow];
            }

            if (! $includeInstallation || $installationCount === 0) {
                $hiddenRows[] = [$professionalRow, $professionalRow];
                $hiddenRows[] = [$installationStart, $installationStart];
            } else {
                $visibleRows[] = [$professionalRow, $installationStart + max(0, $installationCount - 1)];
            }

            $this->writeItemCells(
                $data,
                $tab,
                $products,
                $company,
                $startRow,
                $productCount > 0,
            );

            if ($includeInstallation && $installationCount > 0) {
                $this->writeItemCells(
                    $data,
                    $tab,
                    $installations,
                    $company,
                    $installationStart,
                    true,
                );
            }

            // ---- Opsi 2..N ----
            $shift = max(0, $productCount - 1) + max(0, $installationCount - 1);
            $currentGrandTotal = $grandTotalRow + $shift;
            $blockHeight = $grandTotalRow - $headerRow + 1;

            for ($index = 1; $index < count($blocks); $index++) {
                $block = $blocks[$index];
                $insertAt = $currentGrandTotal + 1;
                $destinationHeader = $insertAt + 1;

                if ($sheetId !== null && $blockHeight > 0) {
                    try {
                        $this->insertRows($sheets, $spreadsheetId, $sheetId, $insertAt, $blockHeight + 1);
                        $this->copyRows(
                            $sheets,
                            $spreadsheetId,
                            $sheetId,
                            $headerRow - 1,
                            $currentGrandTotal,
                            $insertAt,
                            $insertAt + $blockHeight,
                        );
                    } catch (Throwable) {
                        // Duplikasi blok gagal: lanjutkan tanpa menggagalkan simpan.
                    }
                }

                $data[] = $this->singleValue(
                    $tab,
                    'C'.$destinationHeader,
                    'OPTION '.($index + 1).' : '.$block['name'],
                );

                $destinationItems = $destinationHeader + ($startRow - $headerRow);
                $this->writeItemCells(
                    $data,
                    $tab,
                    array_values($block['product_rows'] ?? []),
                    $company,
                    $destinationItems,
                    true,
                );
                $this->writeItemCells(
                    $data,
                    $tab,
                    array_values($block['installation_rows'] ?? []),
                    $company,
                    $destinationItems + 1 + max(1, count($block['product_rows'] ?? [])),
                    true,
                );

                $currentGrandTotal = $insertAt + $blockHeight;
            }

            // ---- Sembunyikan / tampilkan kolom ----
            if ($sheetId !== null) {
                $discColumn = QuotationSheetLayout::discColumn($company);
                if ($discColumn) {
                    $columnRequests[] = $this->dimensionRequest(
                        $sheetId,
                        'COLUMNS',
                        $this->columnIndex($discColumn),
                        $this->columnIndex($discColumn) + 1,
                        ! $this->blocksHaveDiscount($blocks),
                    );
                }

                $durationColumn = QuotationSheetLayout::serviceDurationColumn($company);
                if ($durationColumn) {
                    $columnRequests[] = $this->dimensionRequest(
                        $sheetId,
                        'COLUMNS',
                        $this->columnIndex($durationColumn),
                        $this->columnIndex($durationColumn) + 1,
                        ! $this->blocksHaveServiceDuration($blocks),
                    );
                }

                // ---- Shipping ----
                $shipping = QuotationSheetLayout::shippingCell($company);
                if ($shipping) {
                    $shippingValue = (float) $proposal->effectiveShippingCost();
                    if ($shippingValue > 0) {
                        $data[] = $this->singleValue(
                            $tab,
                            $shipping['column'].$shipping['row'],
                            $shippingValue,
                        );
                        $visibleRows[] = [$shipping['row'], $shipping['row']];
                    } else {
                        $hiddenRows[] = [$shipping['row'], $shipping['row']];
                    }
                }

                foreach ($hiddenRows as [$from, $to]) {
                    $columnRequests[] = $this->dimensionRequest($sheetId, 'ROWS', $from - 1, $to, true);
                }
                foreach ($visibleRows as [$from, $to]) {
                    $columnRequests[] = $this->dimensionRequest($sheetId, 'ROWS', $from - 1, $to, false);
                }
            }

            if ($data !== []) {
                $sheets->spreadsheets_values->batchUpdate(
                    $spreadsheetId,
                    new BatchUpdateValuesRequest([
                        'valueInputOption' => 'USER_ENTERED',
                        'data' => $data,
                    ])
                );
            }

            if ($sheetId !== null && $columnRequests !== []) {
                $sheets->spreadsheets->batchUpdate(
                    $spreadsheetId,
                    new BatchUpdateSpreadsheetRequest(['requests' => $columnRequests])
                );
            }
        });
    }

    /**
     * Tulis sel item ke daftar ValueRange.
     *
     * @param  array<int, ValueRange>  $data
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function writeItemCells(array &$data, string $tab, array $rows, string $company, int $startRow, bool $write): void
    {
        if (! $write || $rows === []) {
            return;
        }

        foreach (QuotationSheetLayout::itemRowCells($rows, $company, $startRow) as $cells) {
            foreach ($cells as $cell => $value) {
                $data[] = $this->singleValue($tab, $cell, $value);
            }
        }
    }

    private function singleValue(string $tab, string $cell, mixed $value): ValueRange
    {
        return new ValueRange([
            'range' => $this->a1Range($tab, $cell),
            'values' => [[$value]],
        ]);
    }

    /**
     * Susun baris produk, PROFESSIONAL SERVICES, dan item instalasi.
     *
     * @return array{0:int, 1:int} [baris PROFESSIONAL SERVICES, baris item instalasi pertama]
     */
    private function layoutItemRows(
        Sheets $sheets,
        string $spreadsheetId,
        ?int $sheetId,
        int $startRow,
        int $productCount,
        int $installationCount,
    ): array {
        if ($productCount > 1 && $sheetId !== null) {
            $this->insertRows($sheets, $spreadsheetId, $sheetId, $startRow, $productCount - 1);
            $this->copyRows(
                $sheets,
                $spreadsheetId,
                $sheetId,
                $startRow - 1,
                $startRow,
                $startRow,
                $startRow + $productCount - 1,
            );
        }

        $professionalRow = $startRow + max(1, $productCount);
        $installationStart = $professionalRow + 1;

        if ($installationCount > 1 && $sheetId !== null) {
            $this->insertRows($sheets, $spreadsheetId, $sheetId, $installationStart, $installationCount - 1);
            $this->copyRows(
                $sheets,
                $spreadsheetId,
                $sheetId,
                $installationStart - 1,
                $installationStart,
                $installationStart,
                $installationStart + $installationCount - 1,
            );
        }

        return [$professionalRow, $installationStart];
    }

    /** @param array<int, array<string, mixed>> $blocks */
    private function blocksHaveDiscount(array $blocks): bool
    {
        foreach ($blocks as $block) {
            foreach ($block['rows'] ?? [] as $row) {
                $discount = $row[8] ?? 0;
                if (is_string($discount)) {
                    $discount = (float) str_replace('%', '', $discount);
                }

                if ((float) $discount > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @param array<int, array<string, mixed>> $blocks */
    private function blocksHaveServiceDuration(array $blocks): bool
    {
        foreach ($blocks as $block) {
            foreach ($block['rows'] ?? [] as $row) {
                if (trim((string) ($row[3] ?? '')) !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    private function columnIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private function dimensionRequest(int $sheetId, string $dimension, int $startIndex, int $endIndex, bool $hidden): SheetsRequest
    {
        return new SheetsRequest([
            'updateDimensionProperties' => new UpdateDimensionPropertiesRequest([
                'range' => new DimensionRange([
                    'sheetId' => $sheetId,
                    'dimension' => $dimension,
                    'startIndex' => $startIndex,
                    'endIndex' => $endIndex,
                ]),
                'properties' => new DimensionProperties(['hiddenByUser' => $hidden]),
                'fields' => 'hiddenByUser',
            ]),
        ]);
    }

    /** Salin blok baris utuh (format + rumus kiri maupun kanan). */
    private function copyRows(
        Sheets $sheets,
        string $spreadsheetId,
        int $sheetId,
        int $sourceStart,
        int $sourceEnd,
        int $destinationStart,
        int $destinationEnd,
    ): void {
        if ($sourceStart < 0 || $sourceEnd <= $sourceStart || $destinationEnd <= $destinationStart) {
            return;
        }

        $request = new SheetsRequest([
            'copyPaste' => new CopyPasteRequest([
                'source' => new GridRange([
                    'sheetId' => $sheetId,
                    'startRowIndex' => $sourceStart,
                    'endRowIndex' => $sourceEnd,
                ]),
                'destination' => new GridRange([
                    'sheetId' => $sheetId,
                    'startRowIndex' => $destinationStart,
                    'endRowIndex' => $destinationEnd,
                ]),
                'pasteType' => 'PASTE_NORMAL',
                'pasteOrientation' => 'NORMAL',
            ]),
        ]);

        $sheets->spreadsheets->batchUpdate(
            $spreadsheetId,
            new BatchUpdateSpreadsheetRequest(['requests' => [$request]])
        );
    }

    /**
     * Tulis ulang isi tab quotation (header, item, total) dari payload yang
     * sudah disusun. Area lama dibersihkan lebih dulu agar tidak ada sisa
     * baris revisi sebelumnya.
     *
     * @param  array<int, array<int, mixed>>  $values
     */
    public function fillQuotationTab(string $spreadsheetId, string $tab, array $values): void
    {
        $rows = max(1, count($values));
        $range = $this->a1Range($tab, 'A1:J'.$rows);

        $this->withSheets(function (Sheets $sheets) use ($spreadsheetId, $tab, $range, $values) {
            try {
                $sheets->spreadsheets_values->clear(
                    $spreadsheetId,
                    $this->a1Range($tab, 'A1:J500'),
                    new ClearValuesRequest
                );
            } catch (Throwable) {
                // Tab baru biasanya kosong; kegagalan clear tidak menghalangi isi.
            }

            $sheets->spreadsheets_values->update(
                $spreadsheetId,
                $range,
                new ValueRange(['values' => array_values($values)]),
                ['valueInputOption' => 'USER_ENTERED']
            );
        });
    }

    /**
     * Tambah atau perbarui baris rekap pusat berdasarkan nomor induk.
     * Revisi R1/R2 memakai baris yang sama dengan dokumen induknya.
     *
     * @param  array<int, mixed>  $values  6 kolom baku
     */
    public function upsertListQuotationRow(
        string $spreadsheetId,
        Proposal $proposal,
        array $values,
        ?CarbonInterface $date = null,
    ): string {
        return $this->withSheets(function (Sheets $sheets) use ($spreadsheetId, $proposal, $values, $date) {
            $tab = $this->recap->ensureCurrentMonthTab($sheets, $spreadsheetId, $date);
            $root = QuotationSheetPayload::rootNumber((string) $proposal->proposal_number);

            $existing = $sheets->spreadsheets_values->get(
                $spreadsheetId,
                $this->a1Range($tab, 'D2:D1000')
            )->getValues() ?? [];

            $targetRow = null;
            foreach ($existing as $index => $row) {
                $number = trim((string) ($row[0] ?? ''));
                if ($number === '') {
                    continue;
                }

                if ($number === (string) $proposal->proposal_number
                    || QuotationSheetPayload::rootNumber($number) === $root) {
                    $targetRow = $index + 2;

                    break;
                }
            }

            if ($targetRow !== null) {
                $sheets->spreadsheets_values->update(
                    $spreadsheetId,
                    $this->a1Range($tab, 'A'.$targetRow.':F'.$targetRow),
                    new ValueRange(['values' => [array_values($values)]]),
                    ['valueInputOption' => 'USER_ENTERED']
                );

                return $tab;
            }

            return $this->recap->appendRow($sheets, $spreadsheetId, $values, $date, $tab);
        });
    }

    /**
     * @return array<int, array{id:int, title:string, index:int|null}>
     */
    private function spreadsheetTabs(Sheets $sheets, string $spreadsheetId): array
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

    /**
     * @param  array<int, mixed>  $values  6 kolom baku List Quotation
     */
    public function appendListQuotationRow(
        string $spreadsheetId,
        array $values,
        ?CarbonInterface $date = null,
        ?string $tabName = null,
    ): string {
        return $this->withSheets(fn (Sheets $sheets) => $this->recap->appendRow(
            $sheets,
            $spreadsheetId,
            $values,
            $date,
            $tabName,
        ));
    }

    /**
     * @template T
     *
     * @param  callable(Sheets): T  $callback
     * @return T
     */
    private function withSheets(callable $callback)
    {
        $refreshed = false;

        while (true) {
            try {
                return $callback(new Sheets($this->oauth->authorizedClient($refreshed)));
            } catch (GoogleSheetsReconnectRequiredException|GoogleSheetsNotConnectedException $e) {
                throw $e;
            } catch (Exception $e) {
                if (! $refreshed && $this->isAuthError($e)) {
                    $refreshed = true;

                    continue;
                }

                if ($this->isAuthError($e)) {
                    GoogleSheetsSetting::current()->markReconnectRequired(
                        __('The Google connection has expired or was revoked. Click "Connect Google Account" again.')
                    );

                    throw GoogleSheetsReconnectRequiredException::make();
                }

                throw new RuntimeException($this->friendlyMessage($e));
            } catch (Throwable $e) {
                throw new RuntimeException($this->friendlyMessage($e));
            }
        }
    }

    private function isAuthError(Exception $exception): bool
    {
        $message = mb_strtolower($exception->getMessage());

        return (int) $exception->getCode() === 401
            || str_contains($message, 'invalid_grant')
            || str_contains($message, 'invalid credentials');
    }

    private function friendlyMessage(Throwable $exception): string
    {
        $message = $exception->getMessage();
        $lower = mb_strtolower($message);

        if (str_contains($lower, 'invalid_grant')) {
            return __('The Google connection has expired or was revoked. Click "Connect Google Account" again.');
        }

        if (str_contains($lower, 'not found') || str_contains($lower, '404')) {
            return __('Spreadsheet was not found. Check the URL/ID and make sure the connected Google account has access.');
        }

        if (str_contains($lower, 'permission') || str_contains($lower, 'forbidden') || str_contains($lower, '403')) {
            return __('The connected Google account does not have access to this spreadsheet. Share it as Editor with the connected Google account.');
        }

        return __('Unable to access Google Sheets: :message', [
            'message' => Str::limit(trim($message) !== '' ? $message : __('unknown error'), 300),
        ]);
    }
}
