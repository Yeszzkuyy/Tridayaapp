<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use App\Services\GoogleSheetsService;
use App\Support\QuotationHeader;
use App\Support\QuotationSheetPayload;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use ReflectionMethod;
use Tests\TestCase;

class QuotationOptionItemFormattingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
    }

    private function sales(): User
    {
        return User::factory()->create(['name' => 'Adi Santosa'])->assignRole('sales');
    }

    private function proposalWithItem(User $sales, array $item, string $pt = 'TPS'): Proposal
    {
        $customer = Customer::create(['name' => 'PT Format Uji', 'pt_group' => $pt]);
        $proposal = Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $sales->id,
            'created_by' => $sales->id,
            'proposal_number' => '001/'.$pt.'-AS/2026',
            'sequence_number' => 1,
            'company_code' => $pt,
            'quotation_year' => 2026,
            'proposal_date' => today()->toDateString(),
            'customer' => $customer->name,
            'letterhead_pt' => $pt,
            'status' => 'draft',
        ]);
        $proposal->items()->create($item);
        $proposal->recalculate();

        return $proposal->fresh();
    }

    public function test_single_option_payload_and_pdf_do_not_show_option_1_label(): void
    {
        $sales = $this->sales();
        $proposal = $this->proposalWithItem($sales, [
            'item_code' => 'TPS-MB-M-ONE',
            'description' => "CCTV MOBOTIX M ONE\n- 4K UHD",
            'option_group' => 'Opsi 1',
            'option_label' => 'Paket Tunggal',
            'quantity' => 1,
            'unit' => 'unit',
            'unit_price' => 5000000,
        ]);

        $payload = QuotationSheetPayload::build($proposal);
        $flat = collect($payload['values'])->flatten()->map(fn ($v) => (string) $v)->implode(' | ');

        $this->assertStringNotContainsString('Option 1', $flat);
        $this->assertStringNotContainsString('OPTION 1', $flat);
        $this->assertNull($payload['blocks'][0]['display_name']);

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.preview', $proposal))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('Option 1', $html);
        $this->assertStringNotContainsString('OPTION 1', $html);
    }

    public function test_item_code_is_uppercase_when_saved_synced_and_rendered(): void
    {
        $this->assertSame('TPS-MB-M-ONE', QuotationHeader::normalizeItemCode('mb-m-one', 'TPS'));

        $inside = User::factory()->create(['name' => 'Audi'])->assignRole('inside-sales');
        $customer = Customer::create(['name' => 'PT Kapital', 'pt_group' => 'TPS']);

        $this->actingAs($inside)
            ->post(route('inside-sales.quotations.retail.store'), [
                'customer_id' => $customer->id,
                'customer' => $customer->name,
                'sales_owner_id' => $inside->id,
                'proposal_date' => today()->toDateString(),
                'letterhead_pt' => 'TPS',
                'is_retail' => 1,
                'tax_rate' => 11,
                'items' => [[
                    'item_code' => 'mb-m-one',
                    'scope_of_supply' => 'mb-m-one',
                    'description' => "CCTV MOBOTIX M ONE\n- 4K UHD",
                    'quantity' => 1,
                    'unit' => 'unit',
                    'unit_price' => 1000000,
                    'discount_type' => 'amount',
                    'discount_value' => 0,
                ]],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $proposal = Proposal::query()->latest('id')->firstOrFail();
        $item = $proposal->items()->firstOrFail();

        $this->assertSame('TPS-MB-M-ONE', $item->item_code);
        $this->assertSame('MB-M-ONE', $item->scope_of_supply);

        $payload = QuotationSheetPayload::build($proposal->fresh());
        $row = $payload['blocks'][0]['product_rows'][0];
        $this->assertSame('TPS-MB-M-ONE', $row[1]);

        $preview = $this->actingAs($inside)
            ->get(route('sales.proposals.preview', $proposal))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('TPS-MB-M-ONE', $preview);
        $this->assertStringNotContainsString('TPS-mb-m-one', $preview);
    }

    public function test_description_sheet_format_uses_partial_bold_runs(): void
    {
        $description = "CCTV MOBOTIX M ONE\n- 4K UHD\n- IP66";
        $method = new ReflectionMethod(GoogleSheetsService::class, 'descriptionBoldRequest');
        $method->setAccessible(true);

        $request = $method->invoke(app(GoogleSheetsService::class), 99, 'E13', $description);
        $data = json_decode(json_encode($request->toSimpleObject()), true);

        $this->assertSame('userEnteredValue,textFormatRuns', $data['updateCells']['fields']);
        $this->assertSame($description, $data['updateCells']['rows'][0]['values'][0]['userEnteredValue']['stringValue']);
        $runs = $data['updateCells']['rows'][0]['values'][0]['textFormatRuns'];
        $this->assertCount(2, $runs);
        $this->assertSame(0, $runs[0]['startIndex']);
        $this->assertTrue($runs[0]['format']['bold']);
        $this->assertSame(strlen("CCTV MOBOTIX M ONE\n"), $runs[1]['startIndex']);
        $this->assertFalse($runs[1]['format']['bold']);
    }

    public function test_blade_pdf_bolds_only_first_description_line(): void
    {
        $sales = $this->sales();
        $proposal = $this->proposalWithItem($sales, [
            'item_code' => 'TPS-MB-M-ONE',
            'description' => "CCTV MOBOTIX M ONE\n- 4K UHD\n- IP66",
            'option_group' => 'Opsi 1',
            'quantity' => 1,
            'unit' => 'unit',
            'unit_price' => 5000000,
        ]);

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.preview', $proposal))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<div class="desc-title">CCTV MOBOTIX M ONE</div>', $html);
        $this->assertStringContainsString('<div class="desc-spec">', $html);
        $this->assertStringContainsString('.items .desc-title { font-weight: bold; }', $html);
        $this->assertStringContainsString('.items .desc-spec { font-weight: normal; }', $html);
        $this->assertStringContainsString('- 4K UHD', $html);
    }
}
