<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Estimator mengelola master supplier sendiri (menu Estimator -> Suppliers)
 * tanpa menunggu Admin. Admin/Purchasing tetap pemilik route admin.suppliers.*,
 * dan modul procurement (PO/invoice/pembayaran supplier) tidak ikut terbuka.
 */
class EstimatorSupplierTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_estimator_can_create_supplier_from_estimator_menu(): void
    {
        $estimator = $this->userWithRole('estimator');

        $this->actingAs($estimator)->get(route('estimator.suppliers.create'))->assertOk();

        $response = $this->actingAs($estimator)->post(route('estimator.suppliers.store'), [
            'name' => 'PT Sumber Teknik',
            'code' => 'SUP-EST-01',
            'contact_person' => 'Rani',
            'phone' => '081298765432',
            'email' => 'rani@sourceteknik.test',
            'address' => 'Jl. Industri No. 7, Bekasi',
            'notes' => 'Distributor panel surya',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('estimator.suppliers'));

        $supplier = Supplier::where('code', 'SUP-EST-01')->firstOrFail();
        $this->assertSame('PT Sumber Teknik', $supplier->name);
        $this->assertTrue($supplier->is_active);
    }

    public function test_estimator_can_edit_reactivate_and_deactivate_supplier(): void
    {
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create([
            'name' => 'PT Sumber Teknik',
            'contact_person' => 'Rani',
            'is_active' => true,
        ]);

        $this->actingAs($estimator)->get(route('estimator.suppliers.edit', $supplier))->assertOk();

        $this->actingAs($estimator)->put(route('estimator.suppliers.update', $supplier), [
            'name' => 'PT Sumber Teknik Utama',
            'contact_person' => 'Rani Pratiwi',
            'is_active' => '1',
        ])->assertRedirect(route('estimator.suppliers'));

        $this->assertSame('Rani Pratiwi', $supplier->fresh()->contact_person);

        // Nonaktifkan lewat aksi hapus (soft-deactivate, data historis aman).
        $this->actingAs($estimator)->delete(route('estimator.suppliers.destroy', $supplier))
            ->assertRedirect(route('estimator.suppliers'));
        $this->assertFalse($supplier->fresh()->is_active);

        // Aktifkan kembali lewat form edit.
        $this->actingAs($estimator)->put(route('estimator.suppliers.update', $supplier), [
            'name' => 'PT Sumber Teknik Utama',
            'is_active' => '1',
        ])->assertRedirect(route('estimator.suppliers'));
        $this->assertTrue($supplier->fresh()->is_active);
    }

    public function test_duplicate_supplier_name_is_rejected(): void
    {
        $estimator = $this->userWithRole('estimator');
        Supplier::create(['name' => 'PT Sumber Teknik', 'is_active' => true]);

        $this->actingAs($estimator)->post(route('estimator.suppliers.store'), [
            'name' => 'PT Sumber Teknik',
            'is_active' => '1',
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_sales_cannot_manage_suppliers_from_estimator_menu(): void
    {
        $sales = $this->userWithRole('sales');

        $this->actingAs($sales)->post(route('estimator.suppliers.store'), [
            'name' => 'PT Lembur Jaya',
        ])->assertForbidden();

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_estimator_cannot_use_admin_supplier_routes(): void
    {
        $estimator = $this->userWithRole('estimator');

        $this->actingAs($estimator)->get(route('admin.suppliers.create'))->assertForbidden();

        $this->actingAs($estimator)->post(route('admin.suppliers.store'), [
            'name' => 'PT Lewat Admin',
        ])->assertForbidden();

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_directory_hides_manage_actions_from_read_only_roles(): void
    {
        $management = $this->userWithRole('management');
        Supplier::create(['name' => 'PT Sumber Teknik', 'is_active' => true]);

        $this->actingAs($management)->get(route('estimator.suppliers'))
            ->assertOk()
            ->assertSee('PT Sumber Teknik')
            ->assertDontSee('Add Supplier');
    }
}
