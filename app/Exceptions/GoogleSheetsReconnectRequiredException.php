<?php

namespace App\Exceptions;

use RuntimeException;

/** Refresh token dicabut/kedaluwarsa; user wajib menghubungkan ulang akun. */
class GoogleSheetsReconnectRequiredException extends RuntimeException
{
    public static function make(?string $detail = null): self
    {
        $message = __('The Google connection has expired or was revoked. Click "Connect Google Account" again.');

        if (filled($detail)) {
            $message .= ' '.$detail;
        }

        return new self($message);
    }
}
