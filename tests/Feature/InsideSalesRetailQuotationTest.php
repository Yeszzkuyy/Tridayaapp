<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InsideSalesRetailQuotationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    private function customer(string $name = 'PT Retail Uji'): Customer
    {
        return Customer::create([
            'name' => $name,
            'pt_group' => 'NTI',
        ]);
    }

    public function test_inside_sales_opens_retail_quotation_form_by_default(): void
    {
        $inside = $this->userWithRole('inside-sales');

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->assertSee('Create Retail Quotation')
            ->assertSee('sales_owner_id', false)
            ->assertSee('name="items[0][description]"', false);
    }

    public function test_super_admin_can_open_retail_quotation_form(): void
    {
        $superAdmin = $this->userWithRole('super-admin');

        $this->actingAs($superAdmin)
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->assertSee('Create Retail Quotation');
    }

    public function test_retail_form_does_not_select_removed_legacy_pic_columns(): void
    {
        $superAdmin = $this->userWithRole('super-admin');
        $queries = [];

        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $this->actingAs($superAdmin)
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk();

        $customerQueries = collect($queries)
            ->filter(fn (string $sql) => str_contains($sql, 'from "customers"'));

        $this->assertTrue($customerQueries->isNotEmpty());
        $this->assertFalse($customerQueries->contains(
            fn (string $sql) => str_contains($sql, 'pic_name')
                || str_contains($sql, 'pic_email')
                || str_contains($sql, 'pic_phone')
        ));
    }

    public function test_inside_sales_can_create_retail_quotation_without_lead_task(): void
    {
        $inside = $this->userWithRole('inside-sales');
        $customer = $this->customer();

        $this->actingAs($inside)
            ->post(route('inside-sales.quotations.retail.store'), [
                'customer_id' => $customer->id,
                'customer' => $customer->name,
                'sales_owner_id' => $inside->id,
                'proposal_date' => now()->toDateString(),
                'letterhead_pt' => 'NTI',
                'tax_rate' => 11,
                'is_retail' => 1,
                'global_discount_type' => 'amount',
                'global_discount_value' => 0,
                'shipping_cost' => 0,
                'items' => [[
                    'description' => 'Barang retail',
                    'quantity' => 2,
                    'unit' => 'pcs',
                    'buying_price' => 1000000,
                    'buying_price_tax_mode' => 'exclude',
                    'margin_percent' => 10,
                    'roundup_step' => -5,
                    'unit_price' => 1100000,
                    'discount_type' => 'percent',
                    'discount_value' => 5,
                ]],
            ])
            ->assertRedirect();

        $proposal = Proposal::latest('id')->firstOrFail();

        $this->assertNull($proposal->lead_id);
        $this->assertNull($proposal->lead_task_id);
        $this->assertTrue($proposal->is_retail);
        $this->assertSame($inside->id, (int) $proposal->sales_owner_id);
        $this->assertSame($inside->id, (int) $proposal->created_by);
        $this->assertSame($customer->name, $proposal->customer);

        $item = $proposal->items()->firstOrFail();
        $this->assertSame('percent', $item->discount_type);
        $this->assertEqualsWithDelta(5.0, (float) $item->discount_value, 0.01);
        $this->assertEqualsWithDelta(2090000.0, (float) $item->subtotal, 0.01);
        $this->assertEqualsWithDelta(2319900.0, (float) $proposal->grand_total, 0.01);
    }

    public function test_retail_quotation_keeps_installation_and_shipping_defaults(): void
    {
        $proposal = Proposal::create([
            'lead_id' => null,
            'proposal_number' => 'Q/RETAIL/'.uniqid(),
            'proposal_date' => now()->toDateString(),
            'customer' => 'PT Retail',
            'is_retail' => true,
            'include_installation' => true,
            'shipping_cost' => 25000,
            'include_shipping' => true,
            'tax_rate' => 11,
            'status' => 'draft',
        ]);
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Instalasi',
            'item_category' => 'installation',
            'quantity' => 1,
            'unit_price' => 500000,
            'discount_type' => 'amount',
            'discount_value' => 0,
        ]);
        $proposal->recalculate();

        $this->assertTrue($proposal->fresh()->hasInstallation());
        $this->assertEqualsWithDelta(25000.0, $proposal->fresh()->effectiveShippingCost(), 0.01);
    }
}
