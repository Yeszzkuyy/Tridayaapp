<?php

namespace App\Support;

use App\Models\AppSetting;

/**
 * Rumus kalkulator penawaran universal (dipakai form, preview, PDF, dan
 * Google Sheets).
 *
 * - Harga modal bersih = buying price tanpa PPN.
 * - Harga jual = modal bersih x (1 + margin%), lalu dibulatkan ke atas
 *   seperti Excel `ROUNDUP(value, roundup_step)`.
 * - Diskon baris mendukung persen atau nominal.
 */
final class QuotationCalculator
{
    /** Step pembulatan yang didukung: -5 (100.000), -4 (10.000), -3 (1.000), 0 (tanpa). */
    public const ROUNDUP_STEPS = [-5, -4, -3, 0];

    /** PPN pembelian mengikuti rumus baku 11% (buying_price / 1.11). */
    public const BUYING_PRICE_VAT_RATE = 11.0;

    public static function vatRate(): float
    {
        return AppSetting::vatRate();
    }

    /** Buying price bersih sebelum PPN berdasarkan mode input supplier. */
    public static function netBuyingPrice(
        float $amount,
        string $taxMode = 'exclude',
        ?float $vatRate = null,
    ): float {
        $rate = $vatRate ?? self::BUYING_PRICE_VAT_RATE;

        if ($taxMode !== 'include' || $rate <= 0) {
            return round(max(0, $amount), 2);
        }

        return round(max(0, $amount) / (1 + ($rate / 100)), 2);
    }

    /**
     * Excel `ROUNDUP(value, digits)`: digit negatif membulatkan ke atas ke
     * kelipatan 10^|digit|. Step 0 berarti tanpa pembulatan.
     */
    public static function roundUp(float $value, int $step = -5): float
    {
        if ($step === 0) {
            return round($value, 2);
        }

        if (! in_array($step, self::ROUNDUP_STEPS, true)) {
            $step = -5;
        }

        $factor = 10 ** abs($step);

        return round(ceil($value / $factor) * $factor, 2);
    }

    /** Harga jual usulan dari modal bersih + margin + pembulatan. */
    public static function suggestedUnitPrice(
        float $netBuyingPrice,
        float $marginPercent,
        int $roundupStep = -5,
    ): float {
        $margin = max(0, $marginPercent);
        $price = max(0, $netBuyingPrice) * (1 + ($margin / 100));

        return self::roundUp($price, $roundupStep);
    }

    /** Nominal diskon satu baris setelah qty x harga. */
    public static function lineDiscountAmount(
        float $quantity,
        float $unitPrice,
        string $discountType = 'percent',
        float $discountValue = 0,
    ): float {
        $gross = max(0, $quantity) * max(0, $unitPrice);
        $value = max(0, $discountValue);

        $amount = $discountType === 'percent'
            ? $gross * min(100, $value) / 100
            : $value;

        return round(min($amount, $gross), 2);
    }

    public static function lineTotal(
        float $quantity,
        float $unitPrice,
        string $discountType = 'percent',
        float $discountValue = 0,
    ): float {
        $gross = max(0, $quantity) * max(0, $unitPrice);

        return round(max(0, $gross - self::lineDiscountAmount($quantity, $unitPrice, $discountType, $discountValue)), 2);
    }

    /** Diskon global (persen/nominal), tidak boleh melebihi subtotal. */
    public static function globalDiscountAmount(
        float $subtotal,
        ?string $discountType,
        float $discountValue,
    ): float {
        $subtotal = max(0, $subtotal);
        $value = max(0, $discountValue);

        if ($subtotal <= 0 || $value <= 0) {
            return 0.0;
        }

        $amount = $discountType === 'percent'
            ? $subtotal * min(100, $value) / 100
            : $value;

        return round(min($amount, $subtotal), 2);
    }
}
