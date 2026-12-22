<?php

namespace App\Services;

use App\Exceptions\GoogleSheetsNotConnectedException;
use App\Exceptions\GoogleSheetsReconnectRequiredException;
use App\Models\GoogleSheetsSetting;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\SalesQuotationMapping;
use App\Support\QuotationSheetLayout;
use App\Support\QuotationSheetPayload;
use Carbon\CarbonInterface;
use Google\Service\Exception;
use Google\Service\Sheets;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\BatchUpdateValuesRequest;
use Google\Service\Sheets\CellData;
use Google\Service\Sheets\CellFormat;
use Google\Service\Sheets\ClearValuesRequest;
use Google\Service\Sheets\CopyPasteRequest;
use Google\Service\Sheets\DimensionProperties;
use Google\Service\Sheets\DimensionRange;
use Google\Service\Sheets\DuplicateSheetRequest;
use Google\Service\Sheets\ExtendedValue;
use Google\Service\Sheets\GridProperties;
use Google\Service\Sheets\GridRange;
use Google\Service\Sheets\InsertDimensionRequest;
use Google\Service\Sheets\NumberFormat;
use Google\Service\Sheets\RepeatCellRequest;
use Google\Service\Sheets\RowData;
use Google\Service\Sheets\SheetProperties;
use Google\Service\Sheets\TextFormat;
use Google\Service\Sheets\TextFormatRun;
use Google\Service\Sheets\UpdateCellsRequest;
use Google\Service\Sheets\Request as SheetsRequest;
use Google\Service\Sheets\UpdateDimensionPropertiesRequest;
use Google\Service\Sheets\UpdateSheetPropertiesRequest;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

    /**
     * Export tab quotation yang sudah di-sync ke PDF lewat endpoint export
     * Google Sheets (`format=pdf` + `gridlines=false`). Area yang diekspor
     * dibatasi ke tabel penawaran kiri (kolom sampai total/ttd/rekening)
     * melalui range layout PT; kolom perhitungan proyek di kanan tidak ikut
     * tercetak.
     */
    public function exportQuotationPdf(Proposal $proposal): string
    {
        $mapping = SalesQuotationMapping::forProposal($proposal);
        $spreadsheetId = trim((string) ($mapping?->spreadsheet_id));

        if ($spreadsheetId === '') {
            throw new RuntimeException(__('Spreadsheet ID is empty. Paste the spreadsheet URL first.'));
        }

        $tab = trim((string) $proposal->google_sheet_tab_name);
        if ($tab === '') {
            throw new RuntimeException(__('Quotation tab is not synced to Google Sheets yet.'));
        }

        $company = strtoupper((string) ($proposal->company_code
            ?: $proposal->letterhead_pt
            ?: $proposal->lead?->customer?->pt_group
            ?: 'WANI'));

        return $this->exportQuotationTabPdf(
            $spreadsheetId,
            $tab,
            QuotationSheetLayout::exportRange($company),
        );
    }

    /**
     * Export satu tab spreadsheet ke PDF lewat endpoint export Google Sheets
     * tanpa gridlines. Selama proses export, tab lain disembunyikan dan kolom
     * di kanan range disembunyikan agar PDF hanya memuat area penawaran kiri;
     * kondisi awal dikembalikan setelah export selesai.
     */
    public function exportQuotationTabPdf(
        string $spreadsheetId,
        string $tab,
        string $range = 'A1:L200',
    ): string {
        preg_match('/^[A-Z]+\d+:([A-Z]+)\d+$/i', trim($range), $rangeMatch);
        $endColumn = strtoupper((string) ($rangeMatch[1] ?? 'L'));

        return $this->withSheets(function (Sheets $sheets) use ($spreadsheetId, $tab, $endColumn) {
            $tabs = $this->spreadsheetTabs($sheets, $spreadsheetId);
            $target = collect($tabs)->first(
                fn (array $row) => mb_strtolower($row['title']) === mb_strtolower($tab)
            );

            if (! $target) {
                throw new RuntimeException(__('Tab ":tab" was not found in the spreadsheet.', ['tab' => $tab]));
            }

            $targetId = (int) $target['id'];
            $targetIndex = (int) ($target['index'] ?? 0);
            $columnCount = max(1, (int) ($target['column_count'] ?? 26));
            $lastLeftColumnIndex = $this->columnIndex($endColumn);
            $hideColumnsFrom = $lastLeftColumnIndex + 1;
            $hideColumns = $hideColumnsFrom < $columnCount;

            $requests = [];
            $restoreHiddenSheets = [];
            $targetWasHidden = (bool) ($target['hidden'] ?? false);
            $moveTargetToFront = $targetIndex !== 0;
            $showTarget = $targetWasHidden;

            foreach ($tabs as $row) {
                $id = (int) $row['id'];
                if ($id === $targetId) {
                    continue;
                }

                if (! (bool) ($row['hidden'] ?? false)) {
                    $restoreHiddenSheets[] = $id;
                    $requests[] = new SheetsRequest([
                        'updateSheetProperties' => new UpdateSheetPropertiesRequest([
                            'properties' => new SheetProperties([
                                'sheetId' => $id,
                                'hidden' => true,
                            ]),
                            'fields' => 'hidden',
                        ]),
                    ]);
                }
            }

            if ($moveTargetToFront || $showTarget) {
                $targetProps = ['sheetId' => $targetId];
                $targetFields = [];

                if ($showTarget) {
                    $targetProps['hidden'] = false;
                    $targetFields[] = 'hidden';
                }
                if ($moveTargetToFront) {
                    $targetProps['index'] = 0;
                    $targetFields[] = 'index';
                }

                $requests[] = new SheetsRequest([
                    'updateSheetProperties' => new UpdateSheetPropertiesRequest([
                        'properties' => new SheetProperties($targetProps),
                        'fields' => implode(',', $targetFields),
                    ]),
                ]);
            }

            if ($hideColumns) {
                $requests[] = $this->dimensionRequest(
                    $targetId,
                    'COLUMNS',
                    $hideColumnsFrom,
                    $columnCount,
                    true,
                );
            }

            $batchApplied = false;

            try {
                if ($requests !== []) {
                    $sheets->spreadsheets->batchUpdate(
                        $spreadsheetId,
                        new BatchUpdateSpreadsheetRequest(['requests' => $requests])
                    );
                    $batchApplied = true;
                }

                $token = $sheets->getClient()->getAccessToken();
                $accessToken = is_array($token) ? (string) ($token['access_token'] ?? '') : (string) $token;
                if ($accessToken === '') {
                    throw new RuntimeException(__('Google Sheets access token is missing.'));
                }

                $response = Http::withToken($accessToken)
                    ->accept('application/pdf')
                    ->timeout(120)
                    ->get($this->quotationPdfExportUrl($spreadsheetId, $targetId));

                $content = (string) $response->body();

                if (! $response->successful() || $content === '' || ! str_starts_with($content, '%PDF')) {
                    throw new RuntimeException(__('Google Sheets did not return a valid PDF file.'));
                }

                return $content;
            } finally {
                if ($batchApplied) {
                    $restoreRequests = [];
                    foreach ($restoreHiddenSheets as $id) {
                        $restoreRequests[] = new SheetsRequest([
                            'updateSheetProperties' => new UpdateSheetPropertiesRequest([
                                'properties' => new SheetProperties([
                                    'sheetId' => (int) $id,
                                    'hidden' => false,
                                ]),
                                'fields' => 'hidden',
                            ]),
                        ]);
                    }

                    if ($moveTargetToFront || $showTarget) {
                        $restoreTargetProps = ['sheetId' => $targetId];
                        $restoreTargetFields = [];

                        if ($showTarget) {
                            $restoreTargetProps['hidden'] = true;
                            $restoreTargetFields[] = 'hidden';
                        }
                        if ($moveTargetToFront) {
                            $restoreTargetProps['index'] = $targetIndex;
                            $restoreTargetFields[] = 'index';
                        }

                        $restoreRequests[] = new SheetsRequest([
                            'updateSheetProperties' => new UpdateSheetPropertiesRequest([
                                'properties' => new SheetProperties($restoreTargetProps),
                                'fields' => implode(',', $restoreTargetFields),
                            ]),
                        ]);
                    }

                    if ($hideColumns) {
                        $restoreRequests[] = $this->dimensionRequest(
                            $targetId,
                            'COLUMNS',
                            $hideColumnsFrom,
                            $columnCount,
                            false,
                        );
                    }

                    if ($restoreRequests !== []) {
                        try {
                            $sheets->spreadsheets->batchUpdate(
                                $spreadsheetId,
                                new BatchUpdateSpreadsheetRequest(['requests' => $restoreRequests])
                            );
                        } catch (Throwable $e) {
                            Log::warning('Failed to restore Google Sheets state after PDF export.', [
                                'spreadsheet_id' => $spreadsheetId,
                                'tab' => $tab,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            }
        });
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
    public function duplicateQuotationTab(
        string $spreadsheetId,
        string $templateTab,
        string $newTab,
        ?string $company = null,
    ): array {
        return $this->withSheets(function (Sheets $sheets) use ($spreadsheetId, $templateTab, $newTab, $company) {
            $info = $this->spreadsheetTabs($sheets, $spreadsheetId);
            $existing = collect($info)->first(
                fn (array $tab) => mb_strtolower($tab['title']) === mb_strtolower($newTab)
            );

            if ($existing) {
                $this->hideQuotationTabGridlines(
                    $sheets,
                    $spreadsheetId,
                    (int) $existing['id'],
                    $company,
                );
                $this->restoreQuotationSalesContactCells(
                    $sheets,
                    $spreadsheetId,
                    $templateTab,
                    $existing['title'],
                    $company,
                );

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

            if ($sheetId !== null) {
                $this->hideQuotationTabGridlines($sheets, $spreadsheetId, $sheetId, $company);
            }

            return ['id' => $sheetId, 'title' => $newTab];
        });
    }

    /**
     * Tab NTI memakai gridlines polos: matikan garis bantu bawaan template
     * tepat setelah tab diduplikasi.
     */
    private function hideQuotationTabGridlines(
        Sheets $sheets,
        string $spreadsheetId,
        int $sheetId,
        ?string $company,
    ): void {
        if (strtoupper(trim((string) $company)) !== 'NTI') {
            return;
        }

        $request = new SheetsRequest([
            'updateSheetProperties' => new UpdateSheetPropertiesRequest([
                'properties' => new SheetProperties([
                    'sheetId' => $sheetId,
                    'gridProperties' => new GridProperties([
                        'hideGridlines' => true,
                    ]),
                ]),
                'fields' => 'gridProperties.hideGridlines',
            ]),
        ]);

        $sheets->spreadsheets->batchUpdate(
            $spreadsheetId,
            new BatchUpdateSpreadsheetRequest(['requests' => [$request]])
        );
    }

    /**
     * Tab NTI sudah membawa blok Account Executive/E-mail/Phone resmi di
     * L3:L5. Pulihkan dari template saat tab lama di-sync ulang agar data
     * user aplikasi tidak menimpa nomor telepon resmi Sales.
     */
    private function restoreQuotationSalesContactCells(
        Sheets $sheets,
        string $spreadsheetId,
        string $templateTab,
        string $targetTab,
        ?string $company,
    ): void {
        if (strtoupper(trim((string) $company)) !== 'NTI') {
            return;
        }

        try {
            $templateValues = $sheets->spreadsheets_values->get(
                $spreadsheetId,
                $this->a1Range($templateTab, 'L3:L5'),
                ['valueRenderOption' => 'FORMATTED_VALUE']
            )->getValues() ?? [];

            if ($templateValues === []) {
                return;
            }

            $sheets->spreadsheets_values->update(
                $spreadsheetId,
                $this->a1Range($targetTab, 'L3:L5'),
                new ValueRange(['values' => $templateValues]),
                ['valueInputOption' => 'RAW']
            );

            // J7 adalah label "Currency" bawaan template; jangan biarkan
            // sisa sync lama menimpanya menjadi ": IDR".
            $currencyLabel = $sheets->spreadsheets_values->get(
                $spreadsheetId,
                $this->a1Range($templateTab, 'J7'),
                ['valueRenderOption' => 'FORMATTED_VALUE']
            )->getValues() ?? [];

            if ($currencyLabel !== []) {
                $sheets->spreadsheets_values->update(
                    $spreadsheetId,
                    $this->a1Range($targetTab, 'J7'),
                    new ValueRange(['values' => $currencyLabel]),
                    ['valueInputOption' => 'RAW']
                );
            }
        } catch (Throwable $e) {
            Log::warning('Failed to restore NTI sales contact cells from template.', [
                'spreadsheet_id' => $spreadsheetId,
                'template' => $templateTab,
                'tab' => $targetTab,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function quotationPdfExportUrl(string $spreadsheetId, int $sheetId): string
    {
        return 'https://docs.google.com/spreadsheets/d/'.rawurlencode($spreadsheetId)
            .'/export?format=pdf&gid='.rawurlencode((string) $sheetId)
            .'&gridlines=false&printtitle=false&sheetnames=false&pagenumbers=false';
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

        $includeInstallation = $proposal->hasInstallation();

        $this->withSheets(function (Sheets $sheets) use (
            $spreadsheetId,
            $tab,
            $sheetId,
            $proposal,
            $company,
            $blocks,
            $includeInstallation,
        ) {
            $detectedRows = $this->detectTemplateRows($sheets, $spreadsheetId, $tab, $company);
            $startRow = $detectedRows['start_row'] ?? QuotationSheetLayout::itemsStartRow($company);
            $headerRow = $detectedRows['header_row']
                ?? (int) (QuotationSheetLayout::optionBlock($company)['header_row'] ?? max(1, $startRow - 1));
            $projectColumns = $detectedRows['project_columns'] ?? QuotationSheetLayout::projectColumns($company);
            $projectProfitBasis = (string) (QuotationSheetLayout::projectCalc($company)['profit_basis'] ?? 'left_total');
            $grandTotalRow = (int) (QuotationSheetLayout::optionBlock($company)['grand_total_row'] ?? ($startRow + 10));
            $data = [];
            $columnRequests = [];
            $hiddenRows = [];
            $visibleRows = [];
            $descriptionCells = [];

            // Baris judul section bawaan template (jika ada) di antara header
            // dan item pertama disembunyikan agar tidak membawa sampel lama.
            for ($row = $headerRow + 1; $row < $startRow; $row++) {
                $hiddenRows[] = [$row, $row];
            }

            foreach (QuotationSheetLayout::headerCells($proposal, $company) as $cell => $value) {
                $data[] = $this->singleValue($tab, $cell, $value);
            }

            // ---- Opsi 1 ----
            $first = $blocks[0];
            $products = array_values($first['product_rows'] ?? []);
            $installations = array_values($first['installation_rows'] ?? []);
            $productItems = array_values(collect($first['products'] ?? [])->all());
            $installationItems = array_values(collect($first['installations'] ?? [])->all());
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
                $descriptionCells,
                $productItems,
                $projectColumns,
                $projectProfitBasis,
            );

            if ($includeInstallation && $installationCount > 0) {
                $this->writeItemCells(
                    $data,
                    $tab,
                    $installations,
                    $company,
                    $installationStart,
                    true,
                    $descriptionCells,
                    $installationItems,
                    $projectColumns,
                    $projectProfitBasis,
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
                    $descriptionCells,
                    array_values(collect($block['products'] ?? [])->all()),
                    $projectColumns,
                    $projectProfitBasis,
                );
                $this->writeItemCells(
                    $data,
                    $tab,
                    array_values($block['installation_rows'] ?? []),
                    $company,
                    $destinationItems + 1 + max(1, count($block['product_rows'] ?? [])),
                    true,
                    $descriptionCells,
                    array_values(collect($block['installations'] ?? [])->all()),
                    $projectColumns,
                    $projectProfitBasis,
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

                // Company/Organization & Project/Subject selalu Bold; fields
                // hanya bold agar fontFamily/fontSize template tidak direset.
                foreach (QuotationSheetLayout::boldCells($company) as $cell) {
                    $columnRequests[] = $this->boldCellRequest($sheetId, $cell);
                }

                $dateCell = QuotationSheetLayout::dateCell($company);
                if ($dateCell) {
                    $columnRequests[] = $this->dateFormatRequest($sheetId, $dateCell);
                }

                // Description: hanya baris pertama (judul produk) yang Bold,
                // baris spesifikasi di bawahnya Normal via textFormatRuns.
                foreach ($descriptionCells as $cell => $description) {
                    $request = $this->descriptionBoldRequest($sheetId, $cell, $description);
                    if ($request) {
                        $columnRequests[] = $request;
                    }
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
     * @return array{header_row:?int, start_row:?int}
     */
    private function detectTemplateRows(
        Sheets $sheets,
        string $spreadsheetId,
        string $tab,
        string $company,
    ): array {
        try {
            $response = $sheets->spreadsheets_values->get(
                $spreadsheetId,
                $this->a1Range($tab, 'A1:Z45'),
                ['valueRenderOption' => 'FORMATTED_VALUE'],
            );

            return QuotationSheetLayout::detectTemplateRows($response->getValues() ?? [], $company);
        } catch (Throwable) {
            return ['header_row' => null, 'start_row' => null, 'project_columns' => []];
        }
    }

    private function insertRows(Sheets $sheets, string $spreadsheetId, int $sheetId, int $startIndex, int $count): void
    {
        if ($count <= 0) {
            return;
        }

        $request = new SheetsRequest([
            'insertDimension' => new InsertDimensionRequest([
                'range' => new DimensionRange([
                    'sheetId' => $sheetId,
                    'dimension' => 'ROWS',
                    'startIndex' => $startIndex,
                    'endIndex' => $startIndex + $count,
                ]),
                'inheritFromBefore' => true,
            ]),
        ]);

        $sheets->spreadsheets->batchUpdate(
            $spreadsheetId,
            new BatchUpdateSpreadsheetRequest(['requests' => [$request]])
        );
    }

    /**
     * Tulis sel item ke daftar ValueRange.
     *
     * @param  array<int, ValueRange>  $data
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function writeItemCells(
        array &$data,
        string $tab,
        array $rows,
        string $company,
        int $startRow,
        bool $write,
        array &$descriptionCells = [],
        array $items = [],
        ?array $projectColumns = null,
        ?string $projectProfitBasis = null,
    ): void {
        if (! $write || $rows === []) {
            return;
        }

        $descriptionColumn = QuotationSheetLayout::itemColumns($company)['description'] ?? null;

        foreach (QuotationSheetLayout::itemRowCells($rows, $company, $startRow) as $index => $cells) {
            foreach ($cells as $cell => $value) {
                $data[] = $this->singleValue($tab, $cell, $value);
            }

            $rowNumber = $startRow + $index;
            $item = $items[$index] ?? null;
            if ($item instanceof ProposalItem) {
                foreach (QuotationSheetLayout::projectCalcRowCells($item, $rowNumber, $company, $projectColumns, $projectProfitBasis) as $cell => $value) {
                    $data[] = $this->singleValue($tab, $cell, $value);
                }
            }

            if ($descriptionColumn !== null && array_key_exists(2, $rows[$index] ?? [])) {
                $descriptionCells[$descriptionColumn.$rowNumber] = (string) ($rows[$index][2] ?? '');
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

    private function gridRangeForCell(int $sheetId, string $cell): GridRange
    {
        if (! preg_match('/^([A-Z]+)(\d+)$/i', trim($cell), $matches)) {
            throw new RuntimeException(__('Invalid spreadsheet cell coordinate: :cell', ['cell' => $cell]));
        }

        $column = $this->columnIndex(strtoupper($matches[1]));
        $row = max(1, (int) $matches[2]) - 1;

        return new GridRange([
            'sheetId' => $sheetId,
            'startRowIndex' => $row,
            'endRowIndex' => $row + 1,
            'startColumnIndex' => $column,
            'endColumnIndex' => $column + 1,
        ]);
    }

    private function boldCellRequest(int $sheetId, string $cell): SheetsRequest
    {
        return new SheetsRequest([
            'repeatCell' => new RepeatCellRequest([
                'range' => $this->gridRangeForCell($sheetId, $cell),
                'cell' => new CellData([
                    'userEnteredFormat' => new CellFormat([
                        'textFormat' => new TextFormat(['bold' => true]),
                    ]),
                ]),
                'fields' => 'userEnteredFormat.textFormat.bold',
            ]),
        ]);
    }

    private function dateFormatRequest(int $sheetId, string $cell): SheetsRequest
    {
        return new SheetsRequest([
            'repeatCell' => new RepeatCellRequest([
                'range' => $this->gridRangeForCell($sheetId, $cell),
                'cell' => new CellData([
                    'userEnteredFormat' => new CellFormat([
                        'numberFormat' => new NumberFormat([
                            'type' => 'DATE',
                            'pattern' => 'dd mmmm yyyy',
                        ]),
                    ]),
                ]),
                'fields' => 'userEnteredFormat.numberFormat',
            ]),
        ]);
    }

    /**
     * Format parsial Description: baris pertama Bold, sisa baris Normal.
     * Hanya field textFormatRuns yang diubah agar font sel tetap utuh.
     */
    private function descriptionBoldRequest(int $sheetId, string $cell, string $description): ?SheetsRequest
    {
        if (trim($description) === '') {
            return null;
        }

        $parts = preg_split('/(\r\n|\r|\n)/', $description, 2, PREG_SPLIT_DELIM_CAPTURE) ?: [$description];
        $firstLine = (string) ($parts[0] ?? '');
        $separator = (string) ($parts[1] ?? '');
        $rest = (string) ($parts[2] ?? '');
        $runs = [
            new TextFormatRun([
                'startIndex' => 0,
                'format' => new TextFormat(['bold' => true]),
            ]),
        ];

        if ($rest !== '') {
            $runs[] = new TextFormatRun([
                'startIndex' => $this->utf16Length($firstLine.$separator),
                'format' => new TextFormat(['bold' => false]),
            ]);
        }

        return new SheetsRequest([
            'updateCells' => new UpdateCellsRequest([
                'range' => $this->gridRangeForCell($sheetId, $cell),
                'rows' => [
                    new RowData([
                        'values' => [
                            new CellData([
                                'userEnteredValue' => new ExtendedValue(['stringValue' => $description]),
                                'textFormatRuns' => $runs,
                            ]),
                        ],
                    ]),
                ],
                'fields' => 'userEnteredValue,textFormatRuns',
            ]),
        ]);
    }

    private function utf16Length(string $value): int
    {
        $encoded = mb_convert_encoding($value, 'UTF-16LE', 'UTF-8');

        return intdiv(strlen($encoded), 2);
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
            'fields' => 'sheets.properties(sheetId,title,index,hidden,gridProperties(columnCount,rowCount))',
        ]);

        return collect($spreadsheet->getSheets() ?? [])
            ->map(function ($sheet) {
                $properties = $sheet->getProperties();
                $grid = $properties->getGridProperties();

                return [
                    'id' => (int) $properties->getSheetId(),
                    'title' => (string) $properties->getTitle(),
                    'index' => $properties->getIndex(),
                    'hidden' => (bool) $properties->getHidden(),
                    'column_count' => (int) ($grid?->getColumnCount() ?: 26),
                    'row_count' => (int) ($grid?->getRowCount() ?: 0),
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
