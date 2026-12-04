<?php

namespace Tests\Feature;

use App\Services\ListQuotationRecapService;
use Carbon\Carbon;
use Tests\TestCase;

class ListQuotationRecapServiceTest extends TestCase
{
    public function test_headers_match_the_six_column_standard(): void
    {
        $this->assertSame(
            ['TANGGAL', 'CUSTOMER', 'SALES', 'NO. QUOTATION', 'KEBUTUHAN', 'CATATAN'],
            ListQuotationRecapService::HEADERS
        );
    }

    public function test_month_tab_detection_supports_indonesian_and_english_names(): void
    {
        $date = Carbon::parse('2026-12-04');

        $this->assertSame('Desember 2026', ListQuotationRecapService::canonicalMonthTab($date));
        $this->assertSame(
            ['Desember 2026', 'December 2026'],
            ListQuotationRecapService::monthTabNames($date)
        );
        $this->assertSame('desember 2026', ListQuotationRecapService::findMonthTab(['November 2026', 'desember 2026'], $date));
        $this->assertSame('DECEMBER 2026', ListQuotationRecapService::findMonthTab(['DECEMBER 2026'], $date));
        $this->assertNull(ListQuotationRecapService::findMonthTab(['November 2026'], $date));
    }

    public function test_previous_month_tab_can_be_found_for_duplication(): void
    {
        $date = Carbon::parse('2026-01-05');

        $this->assertSame('Desember 2025', ListQuotationRecapService::findPreviousMonthTab(['Desember 2025', 'Januari 2026'], $date));
        $this->assertTrue(ListQuotationRecapService::isMonthTab('Desember 2026'));
        $this->assertTrue(ListQuotationRecapService::isMonthTab('DECEMBER 2026'));
        $this->assertFalse(ListQuotationRecapService::isMonthTab('TEMPLATE'));
    }
}
