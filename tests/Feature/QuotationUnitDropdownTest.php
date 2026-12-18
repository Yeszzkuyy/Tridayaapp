<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use App\Support\QuotationSheetPayload;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationUnitDropdownTest extends TestCase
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

    private function lead(User $sales): Lead
    {
        $customer = Customer::create(['name' => 'PT Unit Uji', 'pt_group' => 'TPS']);

        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'TPS',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
            'kebutuhan' => 'CCTV',
            'incoming_date' => today()->toDateString(),
        ]);

        FollowUp::create([
            'customer_id' => $customer->id,
            'lead_id' => $lead->id,
            'description' => 'Follow up awal.',
            'type' => 'note',
            'created_by' => $sales->id,
        ]);

        return $lead;
    }

    public function test_create_form_uses_unit_dropdown_with_five_options(): void
    {
        $sales = $this->sales();
        $lead = $this->lead($sales);

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="items[0][unit]"', $html);
        $this->assertStringNotContainsString('<input type="text" name="items[0][unit]"', $html);

        foreach (ProposalItem::UNIT_OPTIONS as $unit) {
            $this->assertStringContainsString('"value":"'.$unit.'"', $html);
            $this->assertStringContainsString('"label":"'.$unit.'"', $html);
        }
    }

    public function test_edit_matches_old_unit_case_insensitively(): void
    {
        $sales = $this->sales();
        $lead = $this->lead($sales);
        $proposal = Proposal::create([
            'lead_id' => $lead->id,
            'sales_owner_id' => $sales->id,
            'created_by' => $sales->id,
            'proposal_number' => '001/TPS-AS/2026',
            'proposal_date' => today()->toDateString(),
            'customer' => $lead->customer->name,
            'letterhead_pt' => 'TPS',
            'status' => 'draft',
        ]);
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Kamera',
            'quantity' => 1,
            'unit' => 'Unit',
            'unit_price' => 100000,
        ]);

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.edit', $proposal))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<input type="hidden" name="items\[0\]\[unit\]"[^>]*value="UNIT"/', $html);
        $this->assertStringContainsString('"value":"UNIT"', $html);
    }

    public function test_unit_is_uppercase_when_saved_in_sheets_and_pdf(): void
    {
        $sales = $this->sales();
        $lead = $this->lead($sales);

        $this->actingAs($sales)
            ->post(route('sales.proposals.store'), [
                'lead_id' => $lead->id,
                'proposal_date' => today()->toDateString(),
                'letterhead_pt' => 'TPS',
                'items' => [[
                    'item_code' => 'mb-m-one',
                    'description' => 'Kamera',
                    'quantity' => 1,
                    'unit' => 'pcs',
                    'unit_price' => 1000000,
                    'discount_type' => 'amount',
                    'discount_value' => 0,
                ]],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $proposal = Proposal::query()->latest('id')->firstOrFail();
        $item = $proposal->items()->firstOrFail();

        $this->assertSame('PCS', $item->unit);
        $payload = QuotationSheetPayload::build($proposal->fresh());
        $this->assertSame('PCS', $payload['blocks'][0]['product_rows'][0][6]);

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.preview', $proposal))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('>PCS<', $html);
    }

    public function test_new_item_defaults_to_pcs_when_unit_missing(): void
    {
        $item = ProposalItem::create([
            'proposal_id' => Proposal::create([
                'proposal_number' => 'Q/TEST/'.uniqid(),
                'proposal_date' => today()->toDateString(),
                'customer' => 'PT Default',
                'status' => 'draft',
            ])->id,
            'description' => 'Barang',
            'quantity' => 1,
            'unit' => '',
            'unit_price' => 1000,
        ]);

        $this->assertSame('PCS', $item->unit);

        $stored = ProposalItem::create([
            'proposal_id' => $item->proposal_id,
            'description' => 'Barang 2',
            'quantity' => 1,
            'unit' => 'lot',
            'unit_price' => 1000,
        ]);
        $this->assertSame('LOT', $stored->unit);
    }
}
