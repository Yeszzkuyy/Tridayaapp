<?php

namespace App\Services;

use App\Exceptions\GoogleSheetsNotConnectedException;
use App\Exceptions\GoogleSheetsReconnectRequiredException;
use App\Models\GoogleSheetsSetting;
use App\Models\SalesQuotationMapping;
use Carbon\CarbonInterface;
use Google\Service\Sheets;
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
            } catch (\Google\Service\Exception $e) {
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

    private function isAuthError(\Google\Service\Exception $exception): bool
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
