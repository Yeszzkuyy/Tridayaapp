<?php

namespace App\Models;

use App\Support\QuotationCalculator;
use Illuminate\Database\Eloquent\Model;

class ProposalItem extends Model
{
    public const UNIT_OPTIONS = ['SET', 'PCS', 'LOT', 'UNIT', 'ROLL'];

    protected $attributes = [
        'unit' => 'PCS',
    ];

    protected $fillable = [
        'proposal_id',
        'product_id',
        'product_price_log_id',
        'item_code',
        'description',
        'service_duration_months',
        'scope_of_supply',
        'lead_time',
        'stock_status',
        'stock_eta',
        'warranty_info',
        'section',
        'option_group',
        'option_label',
        'item_category',
        'product_image_path',
        'quantity',
        'unit',
        'unit_price',
        'unit_cost',
        'buying_price',
        'buying_price_tax_mode',
        'margin_percent',
        'roundup_step',
        'target_margin_percent',
        'discount',
        'discount_type',
        'discount_value',
        'subtotal',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'float',
        'unit_cost' => 'float',
        'buying_price' => 'float',
        'margin_percent' => 'float',
        'roundup_step' => 'integer',
        'service_duration_months' => 'integer',
        'target_margin_percent' => 'float',
        'discount' => 'float',
        'discount_value' => 'float',
        'subtotal' => 'float',
    ];

    /** Kode/nama item selalu HURUF KAPITAL saat disimpan. */
    public function setItemCodeAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['item_code'] = null;

            return;
        }

        $value = trim((string) $value);
        $this->attributes['item_code'] = $value === '' ? null : strtoupper($value);
    }

    public function setScopeOfSupplyAttribute($value): void
    {
        if ($value === null) {
            $this->attributes['scope_of_supply'] = null;

            return;
        }

        $value = trim((string) $value);
        $this->attributes['scope_of_supply'] = $value === '' ? null : strtoupper($value);
    }

    /** Unit quotation selalu HURUF KAPITAL saat disimpan. */
    public function setUnitAttribute($value): void
    {
        $value = strtoupper(trim((string) $value));
        $this->attributes['unit'] = $value !== '' ? $value : 'PCS';
    }

    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function priceLog()
    {
        return $this->belongsTo(ProductPriceLog::class, 'product_price_log_id');
    }

    /** Subtotal lama (diskon nominal) tetap dipakai kode historis. */
    public static function subtotalFor(float $quantity, float $unitPrice, float $discount): float
    {
        return max(0, $quantity * $unitPrice - max(0, $discount));
    }

    /** Subtotal baru yang memahami diskon persen/nominal. */
    public static function calculateSubtotal(
        float $quantity,
        float $unitPrice,
        string $discountType = 'percent',
        float $discountValue = 0,
    ): float {
        return QuotationCalculator::lineTotal($quantity, $unitPrice, $discountType, $discountValue);
    }

    public function discountAmount(): float
    {
        [$type, $value] = $this->effectiveDiscount();

        return QuotationCalculator::lineDiscountAmount(
            (float) $this->quantity,
            (float) $this->unit_price,
            $type,
            $value,
        );
    }

    /**
     * Baris lama hanya menyimpan `discount` nominal. Bila tipe masih default
     * `percent` dan `discount_value` kosong, perlakukan sebagai nominal agar
     * diskon historis tidak berubah menjadi persen.
     *
     * @return array{0:string, 1:float}
     */
    public function effectiveDiscount(): array
    {
        $type = in_array($this->discount_type, ['percent', 'amount'], true)
            ? $this->discount_type
            : 'percent';
        $value = (float) ($this->discount_value ?? 0);

        if ($type === 'percent' && $value <= 0 && (float) ($this->discount ?? 0) > 0) {
            return ['amount', (float) $this->discount];
        }

        return [$type, $value];
    }

    public function grossAmount(): float
    {
        return round((float) $this->quantity * (float) $this->unit_price, 2);
    }

    public function lineTotal(): float
    {
        [$type, $value] = $this->effectiveDiscount();

        return QuotationCalculator::lineTotal(
            (float) $this->quantity,
            (float) $this->unit_price,
            $type,
            $value,
        );
    }

    /** Harga modal bersih sebelum PPN (dipakai menghitung margin). */
    public function netBuyingPrice(): ?float
    {
        if ($this->buying_price !== null && (float) $this->buying_price > 0) {
            return QuotationCalculator::netBuyingPrice(
                (float) $this->buying_price,
                (string) ($this->buying_price_tax_mode ?: 'exclude'),
            );
        }

        return $this->unit_cost === null ? null : (float) $this->unit_cost;
    }

    public function suggestedUnitPrice(): ?float
    {
        $cost = $this->netBuyingPrice();

        if ($cost === null) {
            return null;
        }

        return QuotationCalculator::suggestedUnitPrice(
            $cost,
            (float) ($this->margin_percent ?? $this->target_margin_percent ?? 0),
            (int) ($this->roundup_step ?? -5),
        );
    }

    public function hasProductImage(): bool
    {
        return filled($this->product_image_path);
    }

    public function isInstallation(): bool
    {
        return $this->item_category === 'installation';
    }
}
