<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Proposal;
use App\Models\SalesQuotationMapping;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesQuotationAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function user(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    private function lead(User $sales, string $opportunityType = 'retail'): Lead
    {
        $customer = Customer::create([
            'name' => 'PT Akses Sales',
            'pt_group' => 'NTI',
            'status' => 'lead',
        ]);

        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'end_user',
            'opportunity_type' => $opportunityType,
            'status' => 'hot',
            'kebutuhan' => 'Butuh CCTV',
            'need_type' => 'cctv',
            'incoming_date' => now()->toDateString(),
            'assigned_to' => $sales->id,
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

    private function storePayload(Lead $lead, array $overrides = []): array
    {
        return array_merge([
            'lead_id' => $lead->id,
            'proposal_date' => now()->toDateString(),
            'items' => [
                [
                    'description' => 'Kamera CCTV',
                    'quantity' => 2,
                    'unit' => 'unit',
                    'unit_price' => 500000,
                ],
            ],
        ], $overrides);
    }

    public function test_sales_can_open_and_save_quotation(): void
    {
        $sales = $this->user('sales', ['name' => 'Tsamara', 'email' => 'tsamara@example.com']);
        $lead = $this->lead($sales);

        SalesQuotationMapping::create([
            'sales_name' => 'Tsamara',
            'user_id' => $sales->id,
            'company_code' => 'NTI',
            'sales_code' => 'TP',
            'spreadsheet_title' => 'Q-TP-2026-NTI',
            'spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);

        $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->assertSee('Create Quotation')
            ->assertSee('Tsamara');

        $this->actingAs($sales)
            ->post(route('sales.proposals.store'), $this->storePayload($lead))
            ->assertRedirect();

        $proposal = Proposal::query()->latest('id')->firstOrFail();

        $this->assertSame($sales->id, $proposal->sales_owner_id);
        $this->assertSame('001/NTI-TP/'.now()->year, $proposal->proposal_number);
        $this->assertTrue($proposal->is_retail);
        $this->assertSame('TT in Advance', $proposal->payment_terms_text);
    }

    public function test_sales_can_override_opportunity_type_and_sales_owner(): void
    {
        $sales = $this->user('sales', ['name' => 'Budi']);
        $other = $this->user('sales', ['name' => 'Yanita']);
        $lead = $this->lead($sales, 'retail');

        $this->actingAs($sales)
            ->post(route('sales.proposals.store'), $this->storePayload($lead, [
                'is_retail' => '0',
                'sales_owner_id' => $other->id,
            ]))
            ->assertRedirect();

        $proposal = Proposal::query()->latest('id')->firstOrFail();

        $this->assertFalse($proposal->is_retail);
        $this->assertSame($other->id, $proposal->sales_owner_id);
    }

    public function test_super_admin_and_inside_sales_can_open_quotation_form(): void
    {
        $sales = $this->user('sales', ['name' => 'Budi']);
        $lead = $this->lead($sales);
        $superAdmin = $this->user('super-admin');
        $inside = $this->user('inside-sales');

        $this->actingAs($superAdmin)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk();

        $lead->tasks()->create([
            'title' => 'Buat quotation',
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'todo',
            'opportunity_type' => 'retail',
        ]);

        $this->actingAs($inside)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk();
    }

    public function test_marketing_still_cannot_create_quotation(): void
    {
        $marketing = $this->user('marketing');
        $sales = $this->user('sales', ['name' => 'Budi']);
        $lead = $this->lead($sales);

        $this->actingAs($marketing)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertForbidden();
    }
}
