<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kredensial OAuth Google Sheets (satu koneksi untuk seluruh aplikasi).
 * Token disimpan terenkripsi; `expires_at` dipakai untuk auto-refresh.
 */
class GoogleSheetsSetting extends Model
{
    protected $fillable = [
        'access_token',
        'refresh_token',
        'expires_at',
        'connected_email',
        'last_error',
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'expires_at' => 'datetime',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1]);
    }

    public function isConnected(): bool
    {
        return filled($this->access_token) || filled($this->refresh_token);
    }

    public function needsReconnect(): bool
    {
        return filled($this->last_error);
    }

    public function markReconnectRequired(string $message): void
    {
        $this->forceFill([
            'access_token' => null,
            'last_error' => $message,
        ])->save();
    }

    public function clearError(): void
    {
        if ($this->last_error !== null) {
            $this->forceFill(['last_error' => null])->save();
        }
    }
}
