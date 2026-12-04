<?php

namespace App\Services;

use App\Exceptions\GoogleSheetsNotConnectedException;
use App\Exceptions\GoogleSheetsReconnectRequiredException;
use App\Models\GoogleSheetsSetting;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Sheets;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * OAuth 2.0 Google Sheets: membuat URL consent, menukar authorization code,
 * menyimpan token terenkripsi, dan memperbarui access token otomatis.
 */
class GoogleSheetsOAuthService
{
    public function isConfigured(): bool
    {
        return filled(config('services.google_sheets.client_id'))
            && filled(config('services.google_sheets.client_secret'));
    }

    public function redirectUri(): string
    {
        return (string) (config('services.google_sheets.redirect_uri')
            ?: url('/inside-sales/settings/spreadsheets/callback'));
    }

    /**
     * Client dasar dengan scope Sheets + Drive dan akses offline agar
     * refresh_token permanen didapat.
     */
    public function client(): Client
    {
        $client = new Client();
        $client->setApplicationName((string) config('app.name', '3DY App'));
        $client->setClientId((string) config('services.google_sheets.client_id'));
        $client->setClientSecret((string) config('services.google_sheets.client_secret'));
        $client->setRedirectUri($this->redirectUri());
        $client->setScopes([Sheets::SPREADSHEETS, Drive::DRIVE]);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);

        return $client;
    }

    public function authorizationUrl(string $state): string
    {
        $client = $this->client();
        $client->setState($state);

        return $client->createAuthUrl();
    }

    /**
     * Tukar authorization code menjadi token, lalu simpan sebagai koneksi
     * tunggal aplikasi.
     */
    public function handleCallback(string $code): GoogleSheetsSetting
    {
        $client = $this->client();

        try {
            $token = $client->fetchAccessTokenWithAuthCode($code);
        } catch (Throwable $e) {
            Log::warning('Google Sheets OAuth callback failed.', ['error' => $e->getMessage()]);

            throw new \RuntimeException(__('Google authorization failed. Please try connecting again.'));
        }

        if (! is_array($token) || filled($token['error'] ?? null) || blank($token['access_token'] ?? null)) {
            Log::warning('Google Sheets OAuth token rejected.', [
                'error' => $token['error'] ?? null,
                'description' => $token['error_description'] ?? null,
            ]);

            throw new \RuntimeException(__('Google authorization was rejected. Please try connecting again.'));
        }

        $setting = GoogleSheetsSetting::current();
        $email = $this->fetchConnectedEmail($client, $token['access_token']);

        $this->persistToken($setting, $token, $email);
        $setting->forceFill(['last_error' => null])->save();

        return $setting->refresh();
    }

    /**
     * Client siap pakai. Access token yang kedaluwarsa diperbarui otomatis
     * dengan refresh_token; bila refresh ditolak, koneksi ditandai perlu
     * dihubungkan ulang (tanpa melempar 500 ke halaman).
     */
    public function authorizedClient(bool $forceRefresh = false): Client
    {
        $setting = GoogleSheetsSetting::current();

        if (! $setting->isConnected()) {
            throw GoogleSheetsNotConnectedException::make();
        }

        $client = $this->client();
        $mustRefresh = $forceRefresh
            || blank($setting->access_token)
            || $setting->expires_at === null
            || $setting->expires_at->lte(now()->addMinute());

        if ($mustRefresh && filled($setting->refresh_token)) {
            $this->refresh($client, $setting);
        } elseif ($mustRefresh && filled($setting->expires_at) && $setting->expires_at->isPast()) {
            $setting->markReconnectRequired(__('The Google connection has expired. Click "Connect Google Account" again.'));
            throw GoogleSheetsReconnectRequiredException::make();
        }

        if (blank($setting->access_token)) {
            throw GoogleSheetsNotConnectedException::make();
        }

        $client->setAccessToken((string) $setting->access_token);

        return $client;
    }

    public function disconnect(): void
    {
        $setting = GoogleSheetsSetting::current();
        $setting->forceFill([
            'access_token' => null,
            'refresh_token' => null,
            'expires_at' => null,
            'connected_email' => null,
            'last_error' => null,
        ])->save();
    }

    private function refresh(Client $client, GoogleSheetsSetting $setting): void
    {
        try {
            $token = $client->fetchAccessTokenWithRefreshToken((string) $setting->refresh_token);
        } catch (Throwable $e) {
            Log::warning('Google Sheets token refresh failed.', ['error' => $e->getMessage()]);

            if ($this->isRevokedRefresh($e->getMessage())) {
                $setting->markReconnectRequired(__('The Google connection has expired or was revoked. Click "Connect Google Account" again.'));

                throw GoogleSheetsReconnectRequiredException::make();
            }

            throw new \RuntimeException(__('Unable to access Google Sheets: :message', [
                'message' => Str::limit($e->getMessage(), 300),
            ]));
        }

        if (! is_array($token) || filled($token['error'] ?? null) || blank($token['access_token'] ?? null)) {
            Log::warning('Google Sheets refresh token rejected.', [
                'error' => $token['error'] ?? null,
                'description' => $token['error_description'] ?? null,
            ]);

            $detail = trim((string) ($token['error'] ?? '').' '.(string) ($token['error_description'] ?? ''));
            if ($this->isRevokedRefresh($detail)) {
                $setting->markReconnectRequired(__('The Google connection has expired or was revoked. Click "Connect Google Account" again.'));

                throw GoogleSheetsReconnectRequiredException::make();
            }

            throw new \RuntimeException(__('Unable to access Google Sheets: :message', [
                'message' => Str::limit($detail !== '' ? $detail : __('unknown error'), 300),
            ]));
        }

        $this->persistToken($setting, $token, $setting->connected_email);
    }

    private function isRevokedRefresh(string $message): bool
    {
        $message = mb_strtolower($message);

        return str_contains($message, 'invalid_grant')
            || str_contains($message, 'revoked')
            || str_contains($message, 'invalid credentials');
    }

    /**
     * @param  array<string, mixed>  $token
     */
    private function persistToken(GoogleSheetsSetting $setting, array $token, ?string $email): void
    {
        $expiresIn = (int) ($token['expires_in'] ?? 3600);
        $refreshToken = filled($token['refresh_token'] ?? null)
            ? (string) $token['refresh_token']
            : $setting->refresh_token;

        $setting->forceFill([
            'access_token' => (string) $token['access_token'],
            'refresh_token' => $refreshToken,
            'expires_at' => now()->addSeconds(max(0, $expiresIn - 60)),
            'connected_email' => $email,
            'last_error' => null,
        ])->save();
    }

    /**
     * Email akun Google yang memberi izin. Kegagalan di sini tidak boleh
     * membatalkan koneksi yang sebenarnya sudah berhasil.
     */
    private function fetchConnectedEmail(Client $client, string $accessToken): ?string
    {
        try {
            $client->setAccessToken($accessToken);
            $drive = new Drive($client);
            $about = $drive->about->get(['fields' => 'user(emailAddress)']);

            return $about->getUser()?->getEmailAddress() ?: null;
        } catch (Throwable $e) {
            Log::warning('Google Sheets connected email lookup failed.', [
                'error' => Str::limit($e->getMessage(), 200),
            ]);

            return null;
        }
    }
}
