<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\CustomerContact;

/**
 * Aturan pengisian otomatis kolom Phone pada form Create Quotation.
 *
 * Urutan prioritas:
 * 1. WhatsApp PIC terpilih
 * 2. Telepon kantor Customer/Lead
 *
 * Nilai kosong / null / spasi / "-" dilewati. Bila tidak ada nomor sama
 * sekali, field diisi "-" agar ikut tersimpan dan tampil di PDF/Sheets.
 */
class QuotationContactPrefill
{
    public const DEFAULT_VALUE = '-';

    public static function phone(?Customer $customer, ?CustomerContact $contact = null): string
    {
        $contact ??= $customer?->preferredContact();

        $candidates = [
            $contact?->whatsapp,
            $customer?->phone,
        ];

        foreach ($candidates as $candidate) {
            $value = self::clean($candidate);

            if ($value !== '') {
                return $value;
            }
        }

        return self::DEFAULT_VALUE;
    }

    private static function clean(?string $value): string
    {
        $value = trim((string) $value);

        return in_array($value, ['', self::DEFAULT_VALUE], true) ? '' : $value;
    }
}
