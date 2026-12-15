<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerInsideSalesUnificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithRoles(string $name, array $roles): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->syncRoles($roles);

        return $user;
    }

    public function test_customer_list_shows_new_source_filters_and_hides_old_options(): void
    {
        $admin = $this->userWithRoles('Admin', ['super-admin']);
        Customer::create(['name' => 'PT Retail Satu', 'pt_group' => 'NTI', 'status' => 'deal', 'opportunity_type' => 'retail']);
        Customer::create(['name' => 'PT Project Dua', 'pt_group' => 'MGK', 'status' => 'deal', 'opportunity_type' => 'project']);
        Customer::create([
            'name' => 'PT Arsip Tiga',
            'pt_group' => 'TPS',
            'status' => 'deal',
            'opportunity_type' => 'project',
            'archived_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('All')
            ->assertSee('Retail (Inside Sales)')
            ->assertSee('Project (Sales)')
            ->assertSee('Archived')
            ->assertDontSee('Customers & Prospects')
            ->assertDontSee('Prospects')
            ->assertSee('PT Retail Satu')
            ->assertSee('PT Project Dua')
            ->assertDontSee('PT Arsip Tiga')
            ->assertSee('Retail')
            ->assertSee('Project');

        $this->actingAs($admin)->get(route('customers.index', ['status' => 'retail']))
            ->assertOk()
            ->assertSee('PT Retail Satu')
            ->assertDontSee('PT Project Dua');

        $this->actingAs($admin)->get(route('customers.index', ['status' => 'project']))
            ->assertOk()
            ->assertSee('PT Project Dua')
            ->assertDontSee('PT Retail Satu');

        $this->actingAs($admin)->get(route('customers.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('PT Arsip Tiga')
            ->assertDontSee('PT Retail Satu');

        $this->actingAs($admin)->get(route('customers.index', ['status' => 'all', 'pt_group' => 'NTI']))
            ->assertOk()
            ->assertSee('PT Retail Satu')
            ->assertDontSee('PT Project Dua');
    }

    public function test_main_create_saves_multiple_pics_source_and_sales_owner_then_searchable(): void
    {
        $admin = $this->userWithRoles('Admin', ['super-admin']);
        $inside = $this->userWithRoles('Aldy', ['inside-sales']);

        $this->actingAs($admin)->post(route('customers.store'), [
            'name' => 'PT Retail Baru',
            'pt_group' => 'NTI',
            'opportunity_type' => 'retail',
            'sales_owner_id' => $inside->id,
            'status' => 'deal',
            'contacts' => [
                ['name' => 'Budi Utama', 'position' => 'Manager', 'phone' => '02112345', 'whatsapp' => '08123456789', 'email' => 'budi@example.test', 'is_primary' => 1],
                ['name' => 'Sari Finance', 'position' => 'Finance', 'phone' => '02199999', 'email' => 'sari@example.test'],
            ],
        ])->assertRedirect(route('customers.index'));

        $customer = Customer::where('name', 'PT Retail Baru')->firstOrFail();

        $this->assertSame('retail', $customer->opportunity_type);
        $this->assertSame($inside->id, (int) $customer->sales_owner_id);
        $this->assertSame(2, $customer->contacts()->count());
        $this->assertSame('Budi Utama', $customer->primaryContact()->name);
        $this->assertSame('02112345', $customer->primaryContact()->phone);

        $this->actingAs($admin)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('PT Retail Baru')
            ->assertSee('Aldy')
            ->assertSee('Budi Utama')
            ->assertSee(\App\Support\PhoneFormatter::format('08123456789'));

        $this->actingAs($admin)->get(route('customers.index', ['search' => '02199999']))
            ->assertOk()
            ->assertSee('PT Retail Baru')
            ->assertDontSee('PT Project Lain');

        // Perubahan dari Customer List Utama langsung terlihat di menu Inside Sales.
        $this->actingAs($inside)->get(route('inside-sales.customers.index'))
            ->assertOk()
            ->assertSee('PT Retail Baru');
    }

    public function test_inside_sales_can_create_and_update_customer_into_shared_master(): void
    {
        $admin = $this->userWithRoles('Admin', ['super-admin']);
        $inside = $this->userWithRoles('Dini', ['inside-sales']);

        $this->actingAs($inside)->get(route('inside-sales.customers.create'))
            ->assertOk()
            ->assertSee('Retail (Inside Sales)')
            ->assertSee('Project (Sales)');

        $this->actingAs($inside)->post(route('inside-sales.customers.store'), [
            'name' => 'PT Klien Retail',
            'pt_group' => 'WANI',
            'contacts' => [
                ['name' => 'Ibu Rosa', 'position' => 'Owner', 'phone' => '08120000111', 'email' => 'rosa@example.test', 'is_primary' => 1],
            ],
        ])->assertRedirect(route('inside-sales.customers.index'));

        $customer = Customer::where('name', 'PT Klien Retail')->firstOrFail();

        $this->assertSame('retail', $customer->opportunity_type);
        $this->assertSame($inside->id, (int) $customer->created_by);
        $this->assertSame($inside->id, (int) $customer->sales_owner_id);
        $this->assertSame('Ibu Rosa', $customer->primaryContact()->name);

        // Customer muncul di Customer List Utama.
        $this->actingAs($admin)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('PT Klien Retail')
            ->assertSee('Ibu Rosa')
            ->assertSee('Dini');

        // Edit dari menu Inside Sales memperbarui master yang sama.
        $this->actingAs($inside)->put(route('inside-sales.customers.update', $customer), [
            'name' => 'PT Klien Retail Update',
            'pt_group' => 'WANI',
            'opportunity_type' => 'retail',
            'sales_owner_id' => $inside->id,
            'contacts' => [
                ['id' => $customer->primaryContact()->id, 'name' => 'Ibu Rosa Baru', 'position' => 'Director', 'whatsapp' => '08120999888', 'is_primary' => 1],
                ['name' => 'Pak Dedi', 'phone' => '08127777666'],
            ],
        ])->assertRedirect(route('inside-sales.customers.index'));

        $customer->refresh();
        $this->assertSame('PT Klien Retail Update', $customer->name);
        $this->assertSame('Ibu Rosa Baru', $customer->primaryContact()->name);
        $this->assertSame(2, $customer->contacts()->count());

        $this->actingAs($admin)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('PT Klien Retail Update')
            ->assertSee('Ibu Rosa Baru');

        // Dan data tetap tampil di menu Inside Sales.
        $this->actingAs($inside)->get(route('inside-sales.customers.index'))
            ->assertOk()
            ->assertSee('PT Klien Retail Update')
            ->assertSee('Ibu Rosa Baru');
    }

    public function test_lead_retail_marks_customer_as_retail_and_assigns_owner(): void
    {
        $inside = $this->userWithRoles('Aldy', ['inside-sales']);
        $sales = $this->userWithRoles('Sales', ['sales']);

        $this->actingAs($sales)->post(route('leads.store'), [
            'customer_mode' => 'new',
            'customer_name' => 'PT Lead Retail',
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'opportunity_type' => 'retail',
            'inside_sales_id' => $inside->id,
            'kebutuhan' => 'Butuh CCTV',
            'need_type' => 'cctv',
            'incoming_date' => today()->toDateString(),
        ])->assertRedirect();

        $customer = Customer::where('name', 'PT Lead Retail')->firstOrFail();
        $lead = Lead::where('customer_id', $customer->id)->firstOrFail();

        $this->assertSame('lead', $customer->status);
        $this->assertSame('retail', $customer->opportunity_type);
        $this->assertSame($inside->id, (int) $customer->sales_owner_id);
        $this->assertSame('retail', $lead->opportunity_type);
    }
}
