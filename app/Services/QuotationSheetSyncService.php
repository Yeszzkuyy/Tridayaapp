<?php

namespace App\Services;

use App\Models\GoogleSheetsSetting;
use App\Models\Proposal;
use App\Models\SalesQuotationMapping;
use App\Support\QuotationSheetPayload;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Orkestrator sinkronisasi quotation ke Google Sheets.
 *
 * Seluruh panggilan Google dibungkus try-catch: kegagalan koneksi TIDAK
 * boleh menggagalkan penyimpanan quotation / memunculkan 500. Pemanggil
 * menerima array hasil berisi `warning` untuk ditampilkan sebagai toast.
 */
class QuotationSheetSyncService
{
    public function __construct(private GoogleSheetsService $sheets) {}

    /**
     * @return array{status:string, tab:?string, url:?string, warning:?string}
     */
    public function sync(Proposal $proposal): array
    {
        $mapping = SalesQuotationMapping::forProposal($proposal);

        if (! $mapping || blank($mapping->spreadsheet_id)) {
            return ['status' => 'skipped', 'tab' => null, 'url' => null, 'warning' => null];
        }

        if (! GoogleSheetsSetting::current()->isConnected()) {
            return [
                'status' => 'skipped',
                'tab' => null,
                'url' => null,
                'warning' => __('Quotation saved. Google Sheets sync was skipped because the Google account is not connected yet.'),
            ];
        }

        try {
            $payload = QuotationSheetPayload::build($proposal);
            $tabName = QuotationSheetPayload::tabName($proposal);
            $company = app(QuotationPdfService::class)->companyCode($proposal);

            $tab = $this->sheets->duplicateQuotationTab(
                (string) $mapping->spreadsheet_id,
                (string) ($mapping->template_tab_name ?: 'TEMPLATE'),
                $tabName,
                $company,
            );

            $this->sheets->fillQuotationTemplate(
                (string) $mapping->spreadsheet_id,
                $tab['title'],
                $tab['id'] ?? null,
                $proposal,
                $company,
                $payload,
            );

            $recap = SalesQuotationMapping::recapMapping();
            if ($recap && filled($recap->spreadsheet_id)) {
                $this->sheets->upsertListQuotationRow(
                    (string) $recap->spreadsheet_id,
                    $proposal,
                    QuotationSheetPayload::recapValues($proposal),
                );
            }

            $proposal->forceFill([
                'google_sheet_tab_name' => $tab['title'],
                'google_sheet_synced_at' => now(),
            ])->save();

            return [
                'status' => 'synced',
                'tab' => $tab['title'],
                'url' => 'https://docs.google.com/spreadsheets/d/'.$mapping->spreadsheet_id.'/edit',
                'warning' => null,
            ];
        } catch (Throwable $e) {
            Log::warning('Quotation Google Sheets sync failed.', [
                'proposal_id' => $proposal->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'status' => 'failed',
                'tab' => null,
                'url' => null,
                'warning' => __('Quotation saved, but Google Sheets sync failed: :message', [
                    'message' => $e->getMessage(),
                ]),
            ];
        }
    }
}
