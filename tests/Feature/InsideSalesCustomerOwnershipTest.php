<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menu Clients & PIC milik Inside Sales memakai satu tabel master customer
 * dengan dua tab kepemilikan: klien sendiri dan seluruh master (read-only).
 */
class InsideSalesCustomerOwnershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithRole(string $role, string $name): User
    {
        return User::factory()->create(['name' => $name])->assignRole($role);
    }

    private function makeCustomer(string $name, ?User $creator = null, string $pt = 'NTI'): Customer
    {
        return Customer::create([
            'name' => $name,
            'company' => $name,
            'status' => 'deal',
            'pt_group' => $pt,
            'created_by' => $creator?->id,
        ]);
    }

    private function makeRequestTask(Customer $customer, User $sales, User $inside): LeadTask
    {
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => $customer->pt_group ?? 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
        ]);

        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Buatkan quotation untuk '.$customer->name,
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'todo',
            'priority' => 'high',
            'due_date' => today()->addDay(),
        ]);
    }

    public function test_default_tab_only_lists_clients_owned_by_the_logged_in_inside_sales(): void
    {
        $sales = $this->userWithRole('sales', 'Sales Lapangan');
        $inside = $this->userWithRole('inside-sales', 'Inside Sales Satu');
        $otherInside = $this->userWithRole('inside-sales', 'Inside Sales Dua');

        $ownClient = $this->makeCustomer('PT Klien Milik Sendiri', $inside);
        $requestClient = $this->makeCustomer('PT Klien Dari Request', $sales);
        $this->makeRequestTask($requestClient, $sales, $inside);

        $otherClient = $this->makeCustomer('PT Klien Inside Lain', $otherInside);
        $salesClient = $this->makeCustomer('PT Klien Sales Lain', $sales);

        $response = $this->actingAs($inside)->get(route('inside-sales.customers.index'));

        $response->assertOk()
            ->assertSee('Clients & PIC')
            ->assertSee('My Clients (Inside Sales)')
            ->assertSee('All Clients (Help Sales Requests)')
            ->assertSee($ownClient->name)
            ->assertSee($requestClient->name)
            ->assertDontSee($otherClient->name)
            ->assertDontSee($salesClient->name);
    }

    public function test_all_clients_tab_lists_the_whole_master_with_sales_owner_badges(): void
    {
        $sales = $this->userWithRole('sales', 'Sales Pemilik Klien');
        $inside = $this->userWithRole('inside-sales', 'Inside Sales Satu');

        $salesClient = $this->makeCustomer('PT Klien Sales Lapangan', $sales);
        Lead::create([
            'customer_id' => $salesClient->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
        ]);

        $response = $this->actingAs($inside)
            ->get(route('inside-sales.customers.index', ['tab' => 'all']));

        $response->assertOk()
            ->assertSee($salesClient->name)
            ->assertSee('Sales Owner')
            ->assertSee($sales->name)
            ->assertSee(route('inside-sales.customers.show', $salesClient), false)
            ->assertSee('name="tab" value="all"', false);
    }

    public function test_search_and_pagination_keep_the_active_tab(): void
    {
        $sales = $this->userWithRole('sales', 'Sales Lapangan');
        $inside = $this->userWithRole('inside-sales', 'Inside Sales Satu');

        $alpha = $this->makeCustomer('PT Alpha Nusantara', $sales);
        $beta = $this->makeCustomer('PT Beta Sentosa', $sales);

        $this->actingAs($inside)
            ->get(route('inside-sales.customers.index', ['tab' => 'all', 'search' => 'Alpha']))
            ->assertOk()
            ->assertSee($alpha->name)
            ->assertDontSee($beta->name)
            ->assertSee('name="tab" value="all"', false);

        // Pindah halaman tetap membawa tab aktif, bukan kembali ke tab default.
        $this->actingAs($inside)
            ->get(route('inside-sales.customers.index', ['tab' => 'all', 'page' => 2]))
            ->assertOk()
            ->assertSee('name="tab" value="all"', false)
            ->assertSee('tab=all', false);
    }

    public function test_inside_sales_can_open_any_master_customer_read_only(): void
    {
        $sales = $this->userWithRole('sales', 'Sales Lapangan');
        $inside = $this->userWithRole('inside-sales', 'Inside Sales Satu');

        $salesClient = $this->makeCustomer('PT Klien Sales Lapangan', $sales);

        $this->actingAs($inside)
            ->get(route('inside-sales.customers.show', $salesClient))
            ->assertOk()
            ->assertSee($salesClient->name)
            ->assertDontSee('Edit Customer');

        $this->actingAs($inside)
            ->get(route('inside-sales.customers.timeline', $salesClient))
            ->assertOk();

        // Halaman Customer biasa tetap memakai batas kepemilikan Sales.
        $this->actingAs($inside)
            ->get(route('customers.timeline', $salesClient))
            ->assertForbidden();

        $this->actingAs($inside)
            ->get(route('customers.show', $salesClient))
            ->assertForbidden();

        $this->actingAs($inside)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertDontSee($salesClient->name);
    }
}
