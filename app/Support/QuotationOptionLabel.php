<?php

namespace App\Support;

/**
 * Label opsi penawaran mengikuti bahasa aktif aplikasi.
 *
 * Nilai tersimpan di database tetap fleksibel ("Opsi 1" / "Option 1"),
 * sedangkan tampilan selalu memakai kata sesuai locale aktif.
 */
class QuotationOptionLabel
{
    public static function localizedKey(?string $group): string
    {
        $group = trim((string) $group);
        $word = trim((string) __('Opsi'));

        if ($group === '') {
            return $word.' 1';
        }

        if (preg_match('/^(?:Opsi|Option)\s+(\d+)$/i', $group, $matches)) {
            return $word.' '.$matches[1];
        }

        return $group;
    }

    public static function display(?string $group, ?string $customLabel = null): string
    {
        $base = self::localizedKey($group);
        $label = trim((string) $customLabel);

        return $label !== '' ? $base.' - '.$label : $base;
    }

    /** Dokumen resmi (Preview, PDF, Spreadsheet) selalu memakai bahasa Inggris. */
    public static function englishKey(?string $group): string
    {
        $group = trim((string) $group);

        if ($group === '') {
            return 'Option 1';
        }

        if (preg_match('/^(?:Opsi|Option)\s+(\d+)$/i', $group, $matches)) {
            return 'Option '.$matches[1];
        }

        return $group;
    }

    public static function englishDisplay(?string $group, ?string $customLabel = null): string
    {
        $base = self::englishKey($group);
        $label = trim((string) $customLabel);

        return $label !== '' ? $base.' - '.$label : $base;
    }
}
