<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Daftar customer adalah milik company (PT), bukan milik satu Sales.
 *
 * Sales pemegang role sales-<pt> melihat seluruh customer PT-nya dalam satu
 * daftar yang dikelompokkan per PT. Hak ubah tetap hanya untuk customer milik
 * sendiri supaya data rekan satu PT tidak ikut berubah.
 */
class CustomerCompanyScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function user(string $name, array $roles): User
    {
        $user = User::factory()->create(['name' => $name]);
        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function customer(string $name, ?string $pt = 'NTI', ?User $creator = null): Customer
    {
        return Customer::create([
            'name' => $name,
            'pt_group' => $pt,
            'status' => 'deal',
            'created_by' => $creator?->id,
        ]);
    }

    private function lead(Customer $customer, User $sales): Lead
    {
        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => $customer->pt_group ?? 'NTI',
            'segment' => 'vendor',
            'status' => 'warm',
            'assigned_to' => $sales->id,
            'incoming_date' => today()->toDateString(),
        ]);
    }

    public function test_sales_sees_every_customer_of_their_company(): void
    {
        $sales = $this->user('Sales NTI', ['sales', 'sales-nti']);
        $colleague = $this->user('Sales NTI Lain', ['sales', 'sales-nti']);

        $own = $this->customer('PT Klien Milik Sendiri', 'NTI');
        $this->lead($own, $sales);

        $colleagueCustomer = $this->customer('PT Klien Rekan Satu PT', 'NTI');
        $this->lead($colleagueCustomer, $colleague);

        $otherCompany = $this->customer('PT Klien MGK', 'MGK');
        $this->lead($otherCompany, $colleague);

        $this->actingAs($sales)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee($own->name)
            ->assertSee($colleagueCustomer->name)
            ->assertDontSee($otherCompany->name);

        // Detail rekan satu PT boleh dibuka.
        $this->actingAs($sales)
            ->get(route('customers.show', $colleagueCustomer))
            ->assertOk();

        // Company lain tetap tertutup.
        $this->actingAs($sales)
            ->get(route('customers.show', $otherCompany))
            ->assertForbidden();
    }

    public function test_sales_cannot_change_colleague_customer(): void
    {
        $sales = $this->user('Sales NTI', ['sales', 'sales-nti']);
        $colleague = $this->user('Sales NTI Lain', ['sales', 'sales-nti']);

        $colleagueCustomer = $this->customer('PT Klien Rekan', 'NTI', $colleague);
        $this->lead($colleagueCustomer, $colleague);

        $this->actingAs($sales)
            ->get(route('customers.edit', $colleagueCustomer))
            ->assertForbidden();

        $this->actingAs($sales)
            ->patch(route('customers.archive', $colleagueCustomer))
            ->assertForbidden();

        $this->assertNull($colleagueCustomer->fresh()->archived_at);
    }

    public function test_list_is_grouped_per_company_with_totals(): void
    {
        $management = $this->user('Management', ['management']);

        $this->customer('PT Alpha NTI', 'NTI');
        $this->customer('PT Beta NTI', 'NTI');
        $this->customer('PT Gamma MGK', 'MGK');

        $response = $this->actingAs($management)->get(route('customers.index'));

        $response->assertOk()
            ->assertSee('PT Alpha NTI')
            ->assertSee('PT Beta NTI')
            ->assertSee('PT Gamma MGK')
            ->assertSee(__('Company'))
            ->assertSee('NTI')
            ->assertSee('MGK')
            // Header kelompok PT muncul sebelum baris customer PT tersebut.
            ->assertSeeInOrder([__('Company'), 'NTI', 'PT Alpha NTI'], false);
    }

    public function test_legacy_customer_without_company_stays_visible(): void
    {
        $sales = $this->user('Sales NTI', ['sales', 'sales-nti']);
        $legacy = $this->customer('PT Lama Tanpa Group', null);

        $this->actingAs($sales)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee($legacy->name)
            ->assertSee(__('No Company'));
    }

    public function test_company_filter_shown_only_when_user_holds_more_than_one_company(): void
    {
        $multi = $this->user('Sales Dua PT', ['sales', 'sales-nti', 'sales-mgk']);
        $single = $this->user('Sales Satu PT', ['sales', 'sales-nti']);
        $plain = $this->user('Sales Polos', ['sales']);

        $this->actingAs($multi)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee(__('Filter by Company'));

        $this->actingAs($single)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertDontSee(__('Filter by Company'));

        // Sales polos tanpa role PT tetap seperti sebelumnya.
        $this->actingAs($plain)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertDontSee(__('Filter by Company'));
    }

    public function test_company_filter_cannot_be_used_to_open_other_company(): void
    {
        $sales = $this->user('Sales NTI', ['sales', 'sales-nti']);

        $nti = $this->customer('PT Klien NTI', 'NTI');
        $mgk = $this->customer('PT Klien MGK', 'MGK');

        $this->actingAs($sales)
            ->get(route('customers.index', ['pt_group' => 'MGK']))
            ->assertOk()
            ->assertSee($nti->name)
            ->assertDontSee($mgk->name);
    }
}
