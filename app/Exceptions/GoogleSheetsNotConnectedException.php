<?php

namespace App\Exceptions;

use RuntimeException;

/** Google Sheets belum pernah dihubungkan atau token tidak tersedia. */
class GoogleSheetsNotConnectedException extends RuntimeException
{
    public static function make(): self
    {
        return new self(__('Google Sheets is not connected yet. Connect a Google account first.'));
    }
}
