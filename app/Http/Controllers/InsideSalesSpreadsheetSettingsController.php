<?php

namespace App\Http\Controllers;

use App\Exceptions\GoogleSheetsNotConnectedException;
use App\Exceptions\GoogleSheetsReconnectRequiredException;
use App\Models\GoogleSheetsSetting;
use App\Models\SalesQuotationMapping;
use App\Models\User;
use App\Services\GoogleSheetsOAuthService;
use App\Services\GoogleSheetsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class InsideSalesSpreadsheetSettingsController extends Controller
{
    public function index(GoogleSheetsOAuthService $oauth)
    {
        $mappings = SalesQuotationMapping::query()
            ->with('user')
            ->get()
            ->sortBy(fn (SalesQuotationMapping $mapping) => [
                array_search($mapping->company_code, SalesQuotationMapping::COMPANY_CODES, true),
                mb_strtolower($mapping->sales_name),
            ])
            ->values();

        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('inside-sales.settings.spreadsheets', [
            'mappings' => $mappings,
            'users' => $users,
            'connection' => GoogleSheetsSetting::current(),
            'configured' => $oauth->isConfigured(),
            'redirectUri' => $oauth->redirectUri(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mappings' => ['required', 'array'],
            'mappings.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'mappings.*.spreadsheet' => ['nullable', 'string', 'max:2048'],
            'mappings.*.template_tab_name' => ['required', 'string', 'max:100'],
            'mappings.*.is_active' => ['nullable', 'boolean'],
        ]);

        $mappings = SalesQuotationMapping::query()
            ->whereIn('id', array_keys($validated['mappings']))
            ->get()
            ->keyBy('id');

        $normalized = [];
        $errors = [];

        foreach ($validated['mappings'] as $id => $row) {
            $mapping = $mappings->get((int) $id);
            if (! $mapping) {
                continue;
            }

            $raw = trim((string) ($row['spreadsheet'] ?? ''));
            $spreadsheetId = null;
            if ($raw !== '') {
                $spreadsheetId = GoogleSheetsService::extractSpreadsheetId($raw);
                if ($spreadsheetId === null) {
                    $errors["mappings.{$id}.spreadsheet"] = __('Paste a valid Google Sheets URL or Spreadsheet ID.');
                }
            }

            $normalized[(int) $id] = [
                'user_id' => filled($row['user_id'] ?? null) ? (int) $row['user_id'] : null,
                'spreadsheet_id' => $spreadsheetId,
                'template_tab_name' => trim((string) $row['template_tab_name']),
                'is_active' => (bool) ($row['is_active'] ?? false),
            ];

            // Rekap pusat tidak dimiliki Sales mana pun dan selalu memakai
            // tab bulan berjalan.
            if ($mapping->company_code === 'ALL') {
                $normalized[(int) $id]['user_id'] = null;
                $normalized[(int) $id]['template_tab_name'] = 'CURRENT_MONTH';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($normalized, $mappings) {
            foreach ($normalized as $id => $values) {
                $mappings->get($id)?->update($values);
            }
        });

        return redirect()
            ->route('inside-sales.settings.spreadsheets.index')
            ->with('success', __('Spreadsheet mapping saved.'));
    }

    public function test(
        Request $request,
        SalesQuotationMapping $mapping,
        GoogleSheetsService $sheets,
    ): RedirectResponse {
        // Test memakai nilai yang sedang diketik (belum disimpan) agar Admin
        // bisa memverifikasi URL/tab sebelum menekan Save.
        $row = (array) $request->input('mappings.'.$mapping->id, []);
        $rawSpreadsheet = trim((string) ($row['spreadsheet'] ?? ''));
        if ($rawSpreadsheet !== '') {
            $spreadsheetId = GoogleSheetsService::extractSpreadsheetId($rawSpreadsheet);
            if ($spreadsheetId === null) {
                return back()->with('error', __('Paste a valid Google Sheets URL or Spreadsheet ID.'));
            }
            $mapping->spreadsheet_id = $spreadsheetId;
        }

        $tabName = trim((string) ($row['template_tab_name'] ?? ''));
        if ($tabName !== '') {
            $mapping->template_tab_name = $tabName;
        }

        try {
            $message = $sheets->testMapping($mapping);

            return back()->with('success', $message);
        } catch (GoogleSheetsNotConnectedException|GoogleSheetsReconnectRequiredException $e) {
            return back()->with('warning', $e->getMessage());
        } catch (Throwable $e) {
            Log::warning('Google Sheets test connection failed.', [
                'mapping_id' => $mapping->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', $e->getMessage());
        }
    }

    public function connect(GoogleSheetsOAuthService $oauth): RedirectResponse
    {
        if (! $oauth->isConfigured()) {
            return redirect()
                ->route('inside-sales.settings.spreadsheets.index')
                ->with('warning', __('GOOGLE_SHEETS_CLIENT_ID and GOOGLE_SHEETS_CLIENT_SECRET are not configured yet.'));
        }

        $state = Str::random(48);
        session(['google_sheets_oauth_state' => $state]);

        try {
            return redirect()->away($oauth->authorizationUrl($state));
        } catch (Throwable $e) {
            Log::warning('Google Sheets authorization URL failed.', ['error' => $e->getMessage()]);

            return redirect()
                ->route('inside-sales.settings.spreadsheets.index')
                ->with('warning', __('Google authorization failed. Please try connecting again.'));
        }
    }

    public function callback(Request $request, GoogleSheetsOAuthService $oauth): RedirectResponse
    {
        $index = redirect()->route('inside-sales.settings.spreadsheets.index');

        if ($request->filled('error')) {
            return $index->with('warning', __('Google authorization was cancelled or rejected.'));
        }

        $expected = (string) session()->pull('google_sheets_oauth_state', '');
        $state = (string) $request->query('state', '');
        if ($expected === '' || $state === '' || ! hash_equals($expected, $state)) {
            return $index->with('warning', __('The Google authorization session expired. Please click "Connect Google Account" again.'));
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return $index->with('warning', __('Google did not return an authorization code. Please try again.'));
        }

        try {
            $setting = $oauth->handleCallback($code);

            return $index->with('success', $setting->connected_email
                ? __('Google account connected: :email', ['email' => $setting->connected_email])
                : __('Google account connected.'));
        } catch (Throwable $e) {
            Log::warning('Google Sheets OAuth callback error.', ['error' => $e->getMessage()]);

            return $index->with('warning', $e->getMessage());
        }
    }

    public function disconnect(GoogleSheetsOAuthService $oauth): RedirectResponse
    {
        $oauth->disconnect();

        return redirect()
            ->route('inside-sales.settings.spreadsheets.index')
            ->with('success', __('Google account disconnected.'));
    }
}
