<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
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

    public function test_tps_writes_only_the_number_because_label_is_preprinted(): void
    {
        $proposal = $this->proposal('TPS', '001-TPS-DB2026', 'PT Customer', 'Kamera');
        $proposal->update(['is_retail' => true]);
        $proposal->refresh();

        $cells = QuotationSheetLayout::valueCells($proposal, 'TPS');

        $this->assertSame('001-TPS-DB2026', $cells['A1']);
        $this->assertSame('TT in Advance', $cells['F6']);
        $this->assertSame('Retail', $cells['H1']);
    }

    public function test_other_pts_write_number_with_their_own_label(): void
    {
        $nti = $this->proposal('NTI', '001/NTI-TP/2026', 'PT Customer', 'Kamera');
        $mgk = $this->proposal('MGK', '001-MGK-AS/2026', 'PT Customer', 'Kamera');
        $wani = $this->proposal('WANI', '001-FL-WANI-2026', 'PT Customer', 'Kamera');

        $this->assertSame('No. Quotation : 001/NTI-TP/2026', QuotationSheetLayout::valueCells($nti, 'NTI')['A1']);
        $this->assertSame('No. 001-MGK-AS/2026', QuotationSheetLayout::valueCells($mgk, 'MGK')['A1']);
        $this->assertSame('No. : 001-FL-WANI-2026', QuotationSheetLayout::valueCells($wani, 'WANI')['A1']);
    }

    public function test_extra_item_rows_shift_totals_and_signature(): void
    {
        $proposal = $this->proposal('NTI', '001/NTI-TP/2026', 'PT Customer', 'Kamera');

        $this->assertSame(0, QuotationSheetLayout::extraRowsNeeded(10, 'NTI'));
        $this->assertSame(3, QuotationSheetLayout::extraRowsNeeded(13, 'NTI'));
        $this->assertSame('J19', array_key_first(QuotationSheetLayout::totalCells($proposal, 'NTI', 0)));
        $this->assertSame('J22', array_key_first(QuotationSheetLayout::totalCells($proposal, 'NTI', 3)));
    }

    public function test_item_rows_are_mapped_to_template_columns(): void
    {
        $payload = QuotationSheetPayload::build($this->proposal('NTI', '001/NTI-TP/2026', 'PT Customer', 'Kamera'));
        $rows = collect($payload['blocks'])->flatMap(fn ($block) => $block['rows'])->values()->all();

        $cells = QuotationSheetLayout::itemRowCells($rows, 'NTI');

        $this->assertSame('Kamera', $cells[0]['D9']);
        $this->assertSame('Ready Stock', $cells[0]['E9']);
        $this->assertSame('1', (string) $cells[0]['F9']);
        $this->assertSame('1000000', (string) $cells[0]['H9']);
        $this->assertArrayHasKey('J9', $cells[0]);
        $this->assertArrayHasKey('K9', $cells[0]);
    }
}
