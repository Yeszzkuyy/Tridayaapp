<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use App\Support\QuotationHeader;
use App\Support\QuotationSheetLayout;
use App\Support\QuotationSheetPayload;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationSheetLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function proposal(string $pt, string $number, string $customer, string $product): Proposal
    {
        $sales = User::factory()->create(['name' => 'Irfan']);

        $proposal = Proposal::create([
            'sales_owner_id' => $sales->id,
            'created_by' => $sales->id,
            'proposal_number' => $number,
            'sequence_number' => (int) preg_replace('/[^0-9].*/', '', $number),
            'proposal_date' => now()->toDateString(),
            'customer' => $customer,
            'letterhead_pt' => $pt,
            'tax_rate' => 11,
            'payment_scheme' => 'full',
            'status' => 'draft',
        ]);

        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'item_code' => QuotationHeader::normalizeItemCode('BRC-CX30', $pt),
            'description' => $product,
            'option_group' => 'Opsi 1',
            'quantity' => 1,
            'unit' => 'unit',
            'unit_price' => 1000000,
            'lead_time' => 'Ready Stock',
        ]);

        $proposal->recalculate();

        return $proposal->fresh();
    }

    public function test_tab_name_is_sequence_product_and_customer_without_forbidden_characters(): void
    {
        $proposal = $this->proposal('NTI', '001/NTI-TP/2026', 'PT Indimas / Karya: Lestari', 'Rittal');

        $name = QuotationSheetPayload::tabName($proposal);

        $this->assertSame('001 - Rittal - PT Indimas Karya Lestari', $name);
        $this->assertDoesNotMatchRegularExpression('#[\\\\/:*?"\[\]]#', $name);
        $this->assertLessThanOrEqual(100, mb_strlen($name));
    }

    public function test_date_cells_use_long_d_f_y_format_for_every_pt(): void
    {
        $date = now()->format('d F Y');
        $expected = now()->format('d/m/Y');
        $this->assertNotSame($expected, $date);

        $nti = $this->proposal('NTI', '001/NTI-TP/2026', 'PT Customer', 'Kamera');
        $mgk = $this->proposal('MGK', '001-MGK-AS/2026', 'PT Customer', 'Kamera');
        $tps = $this->proposal('TPS', '001-TPS-DB2026', 'PT Customer', 'Kamera');
        $wani = $this->proposal('WANI', '001-FL-WANI-2026', 'PT Customer', 'Kamera');

        $this->assertSame('Quotation Date : '.$date, QuotationSheetLayout::headerCells($nti, 'NTI')['E10']);
        $this->assertSame(': '.$date, QuotationSheetLayout::headerCells($mgk, 'MGK')['K3']);
        $this->assertSame(': '.$date, QuotationSheetLayout::headerCells($tps, 'TPS')['K3']);
        $this->assertSame('Date : '.$date, QuotationSheetLayout::headerCells($wani, 'WANI')['I12']);
        $this->assertStringNotContainsString($expected, implode(' | ', QuotationSheetLayout::headerCells($nti, 'NTI')));
    }

    public function test_bold_cells_and_wani_project_cell_follow_layout(): void
    {
        $this->assertSame(['D3', 'D8'], QuotationSheetLayout::boldCells('NTI'));
        $this->assertSame(['D3', 'D10'], QuotationSheetLayout::boldCells('MGK'));
        $this->assertSame(['D3', 'D8'], QuotationSheetLayout::boldCells('TPS'));
        $this->assertSame(['D8', 'I9'], QuotationSheetLayout::boldCells('WANI'));

        $wani = $this->proposal('WANI', '001-FL-WANI-2026', 'PT Customer', 'Kamera');
        $wani->update(['project_description' => 'Raised Floor Data Center']);
        $cells = QuotationSheetLayout::headerCells($wani->fresh(), 'WANI');
        $this->assertSame('Raised Floor Data Center', $cells['I9']);
        $this->assertArrayNotHasKey('I8', $cells);
    }

    public function test_export_range_only_covers_left_quotation_table_per_pt(): void
    {
        $this->assertSame('A1:L200', QuotationSheetLayout::exportRange('NTI'));
        $this->assertSame('A1:K200', QuotationSheetLayout::exportRange('MGK'));
        $this->assertSame('A1:K200', QuotationSheetLayout::exportRange('TPS'));
        $this->assertSame('A1:K200', QuotationSheetLayout::exportRange('WANI'));
    }

    public function test_nti_header_uses_new_coordinates_and_locked_payment(): void
    {
        $proposal = $this->proposal('NTI', '001/NTI-TP/2026', 'PT Customer', 'Kamera');

        $cells = QuotationSheetLayout::headerCells($proposal, 'NTI');

        $this->assertStringStartsWith('No. Quotation : 001/NTI-TP/2026', $cells['B10']);
        $this->assertStringStartsWith('Quotation Date : ', $cells['E10']);
        $this->assertSame('Delivery Time : 3-5 Days', $cells['I10']);
        $this->assertSame(': PT Customer', $cells['D3']);
        $this->assertArrayNotHasKey('L3', $cells);
        $this->assertArrayNotHasKey('L4', $cells);
        $this->assertArrayNotHasKey('L5', $cells);
        $this->assertSame(': TT in Advance', $cells['L6']);
        $this->assertArrayNotHasKey('J7', $cells);
        $this->assertArrayNotHasKey('L7', $cells);
    }

    public function test_tps_header_has_number_date_delivery_and_payment(): void
    {
        $proposal = $this->proposal('TPS', '001-TPS-DB2026', 'PT Customer', 'Kamera');

        $cells = QuotationSheetLayout::headerCells($proposal, 'TPS');

        $this->assertSame(': PT Customer', $cells['D3']);
        $this->assertSame(': 001-TPS-DB2026', $cells['K4']);
        $this->assertSame(': TT in Advance', $cells['K6']);
    }

    public function test_mgk_and_wani_headers_follow_their_own_labels(): void
    {
        $mgk = $this->proposal('MGK', '001-MGK-AS/2026', 'PT Customer', 'Kamera');
        $wani = $this->proposal('WANI', '001-FL-WANI-2026', 'PT Customer', 'Kamera');

        $this->assertSame('No. 001-MGK-AS/2026', QuotationSheetLayout::headerCells($mgk, 'MGK')['I1']);
        $this->assertSame(': TT in Advance', QuotationSheetLayout::headerCells($mgk, 'MGK')['K5']);
        $this->assertSame(': IDR', QuotationSheetLayout::headerCells($mgk, 'MGK')['K7']);

        $waniCells = QuotationSheetLayout::headerCells($wani, 'WANI');
        $this->assertSame('No. : 001-FL-WANI-2026', $waniCells['B5']);
        $this->assertSame('Payment : TT in Advance', $waniCells['J11']);
        $this->assertSame('Date : '.now()->format('d F Y'), $waniCells['I12']);
        $this->assertArrayNotHasKey('B2', $waniCells);
        $this->assertArrayNotHasKey('J12', $waniCells);
    }

    public function test_item_rows_use_new_columns_starting_row_thirteen(): void
    {
        $proposal = $this->proposal('NTI', '001/NTI-TP/2026', 'PT Customer', 'Kamera');
        $payload = QuotationSheetPayload::build($proposal);
        $rows = collect($payload['blocks'])->flatMap(fn ($block) => $block['rows'])->values()->all();

        $cells = QuotationSheetLayout::itemRowCells($rows, 'NTI');

        $this->assertSame(1, $cells[0]['B13']);
        $this->assertSame('NTI-BRC-CX30', $cells[0]['C13']);
        $this->assertSame('Kamera', $cells[0]['E13']);
        $this->assertSame('Ready Stock', $cells[0]['G13']);
        $this->assertSame('1', (string) $cells[0]['H13']);
        $this->assertSame('1000000', (string) $cells[0]['J13']);
        $this->assertArrayHasKey('K13', $cells[0]);
        $this->assertArrayHasKey('L13', $cells[0]);
    }

    public function test_project_calc_right_columns_fill_msrp_buying_qty_and_formulas_per_pt(): void
    {
        $nti = $this->proposal('NTI', '001/NTI-TP/2026', 'PT Customer', 'Kamera');
        $item = $nti->items()->firstOrFail();
        $item->update(['quantity' => 2, 'unit_price' => 1000000, 'buying_price' => 700000]);
        $item = $item->fresh();

        $cells = QuotationSheetLayout::projectCalcRowCells($item, 14, 'NTI');
        $this->assertSame('NTI-BRC-CX30', $cells['P14']);
        $this->assertSame(2.0, $cells['Q14']);
        $this->assertSame(1000000.0, $cells['R14']);
        $this->assertSame('=Q14*R14', $cells['S14']);
        $this->assertSame('=(R14-U14)/R14', $cells['T14']);
        $this->assertSame(700000.0, $cells['U14']);
        $this->assertSame('=U14*Q14', $cells['V14']);
        $this->assertSame('=(L14-V14)/L14', $cells['W14']);
        $this->assertSame('=L14-V14', $cells['X14']);

        $tpsCells = QuotationSheetLayout::projectCalcRowCells($item, 11, 'TPS');
        $this->assertSame('NTI-BRC-CX30', $tpsCells['O11']);
        $this->assertSame(2.0, $tpsCells['P11']);
        $this->assertSame(1000000.0, $tpsCells['Q11']);
        $this->assertSame('=P11*Q11', $tpsCells['R11']);
        $this->assertSame('=(Q11-T11)/Q11', $tpsCells['S11']);
        $this->assertSame(700000.0, $tpsCells['T11']);
        $this->assertSame('=T11*P11', $tpsCells['U11']);
        $this->assertSame('=(K11-U11)/K11', $tpsCells['V11']);
        $this->assertSame('=K11-U11', $tpsCells['W11']);
    }

    public function test_template_row_detection_skips_merged_section_title_row(): void
    {
        $header = ['', 'No', "Product's Name", '', 'Description', '', 'Estimated Lead Time', 'Qty', 'Unit', 'Pricelist', 'Disc', 'Total Price'];
        $section = ['', 'Full IP Phone'];
        $item = ['', '1', 'NTI-X', '', 'Produk'];

        $rows = array_fill(0, 11, []);
        $rows[] = $header;
        $rows[] = $section;
        $rows[] = $item;

        $detected = QuotationSheetLayout::detectTemplateRows($rows, 'NTI');
        $this->assertSame(12, $detected['header_row']);
        $this->assertSame(14, $detected['start_row']);

        $rowsDirect = array_fill(0, 11, []);
        $rowsDirect[] = $header;
        $rowsDirect[] = $item;
        $direct = QuotationSheetLayout::detectTemplateRows($rowsDirect, 'NTI');
        $this->assertSame(13, $direct['start_row']);
    }

    public function test_project_column_detection_reads_right_header_labels(): void
    {
        $ntiHeader = ['', 'No', "Product's Name", '', 'Description', '', 'Estimated Lead Time', 'Qty', 'Unit', 'Pricelist', 'Disc', 'Total Price',
            '', '', 'SUPPLIER', 'PN/ITEM', 'QTY', 'MSRP', 'SUBTOTAL', 'DISC %', 'BUYING PRICE', 'SUBTOTAL', 'IN %', 'IN VALUE'];
        $this->assertSame([
            'supplier' => 'O',
            'item_code' => 'P',
            'qty' => 'Q',
            'msrp' => 'R',
            'msrp_subtotal' => 'S',
            'margin_percent' => 'T',
            'buying_price' => 'U',
            'buying_subtotal' => 'V',
            'profit_percent' => 'W',
            'profit_value' => 'X',
        ], QuotationSheetLayout::detectProjectColumns($ntiHeader, 'NTI'));

        $mgkHeader = ['', 'No', 'Product Details', '', 'Description', 'Estimated Lead Time', 'Qty', 'Unit', 'Price', 'Disc', 'Total Price',
            '', '', 'SUPPLIER', 'PN/ITEM', 'QTY', 'MSRP', 'SUBTOTAL', 'DISC %', 'BUYING PRICE', 'SUBTOTAL', 'IN %', 'IN VALUE'];
        $detected = QuotationSheetLayout::detectProjectColumns($mgkHeader, 'MGK');
        $this->assertSame('N', $detected['supplier']);
        $this->assertSame('P', $detected['qty']);
        $this->assertSame('Q', $detected['msrp']);
        $this->assertSame('T', $detected['buying_price']);
        $this->assertSame('W', $detected['profit_value']);
    }

    public function test_delivery_time_takes_longest_indent_duration_without_prefix(): void
    {
        $items = collect([
            (object) ['lead_time' => 'Ready Stock', 'stock_status' => null, 'stock_eta' => null],
            (object) ['lead_time' => 'Indent 2-3 Weeks', 'stock_status' => null, 'stock_eta' => null],
            (object) ['lead_time' => 'Indent 4-6 Weeks', 'stock_status' => null, 'stock_eta' => null],
            (object) ['lead_time' => '-', 'stock_status' => null, 'stock_eta' => null],
        ]);

        $this->assertSame('4-6 Weeks', QuotationHeader::deliveryTime($items));
        $this->assertSame('3-5 Days', QuotationHeader::deliveryTime(collect([
            (object) ['lead_time' => 'Ready Stock', 'stock_status' => null, 'stock_eta' => null],
            (object) ['lead_time' => '-', 'stock_status' => null, 'stock_eta' => null],
        ])));
    }

    public function test_item_code_prefix_follows_company_without_dropping_user_typing(): void
    {
        $this->assertSame('NTI-BRC-CX30', QuotationHeader::normalizeItemCode('BRC-CX30', 'NTI'));
        $this->assertSame('MGK-BRC-CX30', QuotationHeader::normalizeItemCode('NTI-BRC-CX30', 'MGK'));
        $this->assertSame('WAN-BRC-CX30', QuotationHeader::normalizeItemCode('BRC-CX30', 'WANI'));
        $this->assertNull(QuotationHeader::normalizeItemCode('', 'TPS'));
    }

    public function test_installation_only_quotation_has_installation_rows_but_no_products(): void
    {
        $proposal = $this->proposal('NTI', '001/NTI-TP/2026', 'PT Customer', 'Kamera');
        $proposal->items()->delete();
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'item_code' => 'VAS-INST-001',
            'description' => 'Instalasi CCTV',
            'option_group' => 'Opsi 1',
            'item_category' => 'installation',
            'quantity' => 1,
            'unit' => 'lot',
            'unit_price' => 500000,
            'lead_time' => '-',
        ]);
        $proposal->update(['include_installation' => true]);

        $block = QuotationSheetPayload::build($proposal->fresh())['blocks'][0];

        $this->assertCount(0, $block['products']);
        $this->assertCount(1, $block['installations']);
        $this->assertSame('VAS-INST-001', $block['installation_rows'][0][1]);
    }
}
