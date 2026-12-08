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

        $this->assertSame('001-Rittal-PT Indimas - Karya- Lestari', $name);
        $this->assertDoesNotMatchRegularExpression('#[\\\\/:*?"\[\]]#', $name);
        $this->assertLessThanOrEqual(100, mb_strlen($name));
    }

    public function test_nti_header_uses_new_coordinates_and_locked_payment(): void
    {
        $proposal = $this->proposal('NTI', '001/NTI-TP/2026', 'PT Customer', 'Kamera');

        $cells = QuotationSheetLayout::headerCells($proposal, 'NTI');

        $this->assertStringStartsWith('No. Quotation : 001/NTI-TP/2026', $cells['B10']);
        $this->assertStringStartsWith('Quotation Date : ', $cells['E10']);
        $this->assertSame('Delivery Time : 3-5 Days', $cells['I10']);
        $this->assertSame(': PT Customer', $cells['D3']);
        $this->assertSame(': Irfan', $cells['L3']);
        $this->assertSame(': TT in Advance', $cells['L6']);
        $this->assertSame(': IDR', $cells['J7']);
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
        $this->assertSame('No. : 001-FL-WANI-2026', $waniCells['B2']);
        $this->assertSame('Payment : TT in Advance', $waniCells['J11']);
        $this->assertStringStartsWith('Date : ', $waniCells['J12']);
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
