<?php

namespace Tests\Feature;

use App\Support\QuotationCalculator;
use Tests\TestCase;

class QuotationCalculatorTest extends TestCase
{
    public function test_buying_price_include_ppn_is_converted_to_net(): void
    {
        $this->assertEqualsWithDelta(1000000.0, QuotationCalculator::netBuyingPrice(1110000, 'include', 11), 0.01);
        $this->assertEqualsWithDelta(1110000.0, QuotationCalculator::netBuyingPrice(1110000, 'exclude', 11), 0.01);
    }

    public function test_roundup_matches_excel_steps(): void
    {
        $this->assertSame(1300000.0, QuotationCalculator::roundUp(1234567, -5));
        $this->assertSame(1240000.0, QuotationCalculator::roundUp(1234567, -4));
        $this->assertSame(1235000.0, QuotationCalculator::roundUp(1234567, -3));
        $this->assertSame(1234567.0, QuotationCalculator::roundUp(1234567, 0));
    }

    public function test_suggested_price_uses_markup_margin_then_roundup(): void
    {
        // 1.000.000 x (1 + 12%) = 1.120.000 -> ROUNDUP -5 = 1.200.000
        $this->assertSame(1200000.0, QuotationCalculator::suggestedUnitPrice(1000000, 12, -5));
        // Tanpa pembulatan tetap 1.120.000
        $this->assertSame(1120000.0, QuotationCalculator::suggestedUnitPrice(1000000, 12, 0));
    }

    public function test_line_discount_supports_percent_and_amount(): void
    {
        $this->assertSame(900000.0, QuotationCalculator::lineTotal(1, 1000000, 'percent', 10));
        $this->assertSame(750000.0, QuotationCalculator::lineTotal(1, 1000000, 'amount', 250000));
        // Diskon tidak boleh melebihi nilai baris.
        $this->assertSame(0.0, QuotationCalculator::lineTotal(1, 1000000, 'amount', 2500000));
    }

    public function test_global_discount_is_capped_to_subtotal(): void
    {
        $this->assertSame(100000.0, QuotationCalculator::globalDiscountAmount(1000000, 'percent', 10));
        $this->assertSame(500000.0, QuotationCalculator::globalDiscountAmount(500000, 'amount', 900000));
    }
}
