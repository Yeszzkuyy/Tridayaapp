<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EstimatorRequest;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Alur pricelist dari Price Request:
 * - item yang belum ada di katalog bisa dibuatkan produk baru atau
 *   dihubungkan ke produk lama,
 * - produk baru langsung punya brand, supplier utama, harga modal, dan
 *   riwayat harga,
 * - duplikat produk ditolak,
 * - antrean Estimator mengurutkan aktivitas terbaru di atas,
 * - jumlah barang selalu angka bulat.
 */
class EstimatorPricelistFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    private function customer(string $name = 'PT Pricelist Flow'): Customer
    {
        return Customer::create(['name' => $name]);
    }

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'brand' => 'Hikvision',
            'name' => 'IP Camera 4MP',
            'model' => 'DS-2CD1043',
            'category' => 'barang',
            'unit' => 'pcs',
            'default_price' => 1000000,
            'cost_price' => 600000,
            'is_active' => true,
            'status' => Product::STATUS_APPROVED,
        ], $attributes));
    }

    private function makeRequest(User $sales, array $overrides = []): EstimatorRequest
    {
        return EstimatorRequest::create(array_merge([
            'customer_id' => $this->customer()->id,
            'requested_by' => $sales->id,
            'status' => 'submitted',
        ], $overrides));
    }

    public function test_answer_creates_catalog_product_for_item_not_in_pricelist(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create(['name' => 'PT Distributor Kamera']);
        $request = $this->makeRequest($sales, ['status' => 'submitted']);
        $item = $request->items()->create([
            'product_id' => null,
            'description' => 'IP Camera 4MP outdoor',
            'quantity' => 2,
            'unit' => 'pcs',
        ]);

        $this->actingAs($estimator)->post(route('estimator.requests.answer', $request), [
            'items' => [[
                'id' => $item->id,
                'supplier_id' => $supplier->id,
                'price' => '1.500.000',
                'stock_status' => 'ready',
                'warranty_info' => '1 year distributor',
                'product_mode' => 'new',
                'product' => [
                    'brand' => 'Dahua',
                    'name' => 'IP Camera 4MP Outdoor',
                    'model' => 'IPC-HFW1431S',
                    'part_number' => 'IPC-HFW1431S-S4',
                    'sku' => 'DH-4MP-OUT',
                    'category' => 'barang',
                    'unit' => 'pcs',
                ],
            ]],
        ])->assertRedirect();

        $item->refresh();
        $this->assertNotNull($item->product_id);
        $this->assertSame('answered', $item->status);

        $product = Product::findOrFail($item->product_id);
        $this->assertSame('Dahua', $product->brand);
        $this->assertSame('IP Camera 4MP Outdoor', $product->name);
        $this->assertSame('IPC-HFW1431S', $product->model);
        $this->assertSame('DH-4MP-OUT', $product->sku);
        $this->assertSame(1500000.0, (float) $product->cost_price);
        $this->assertSame('approved', $product->status);
        $this->assertTrue((bool) $product->is_active);

        $pivot = DB::table('product_suppliers')
            ->where('product_id', $product->id)
            ->where('supplier_id', $supplier->id)
            ->first();
        $this->assertNotNull($pivot);
        $this->assertTrue((bool) $pivot->is_primary);
        $this->assertSame(1500000.0, (float) $pivot->last_cost_price);

        $this->assertDatabaseHas('product_price_logs', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'estimator_request_item_id' => $item->id,
            'price' => 1500000,
            'price_type' => 'cost',
        ]);

        $this->assertSame('answered', $request->fresh()->status);
    }

    public function test_answer_links_item_to_existing_catalog_product_without_duplicate(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create(['name' => 'Vendor Existing']);
        $product = $this->product(['brand' => 'Hikvision', 'name' => 'Switch 8 Port', 'model' => 'DS-3E0108']);
        $request = $this->makeRequest($sales);
        $item = $request->items()->create([
            'product_id' => null,
            'description' => 'Switch 8 port',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);
        $productsBefore = Product::count();

        $this->actingAs($estimator)->post(route('estimator.requests.answer', $request), [
            'items' => [[
                'id' => $item->id,
                'supplier_id' => $supplier->id,
                'price' => '800.000',
                'stock_status' => 'ready',
                'warranty_info' => '1 year',
                'product_mode' => 'existing',
                'product_id' => $product->id,
            ]],
        ])->assertRedirect();

        $item->refresh();
        $this->assertSame($product->id, $item->product_id);
        $this->assertSame($productsBefore, Product::count());
        $this->assertSame(800000.0, (float) $product->fresh()->cost_price);

        $this->assertDatabaseHas('product_price_logs', [
            'product_id' => $product->id,
            'estimator_request_item_id' => $item->id,
            'price' => 800000,
        ]);
    }

    public function test_duplicate_new_product_is_rejected_with_clear_message(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create(['name' => 'Vendor Duplikat']);
        $this->product(['brand' => 'Dahua', 'name' => 'IP Camera 4MP', 'model' => 'IPC-HFW1431S']);
        $request = $this->makeRequest($sales);
        $item = $request->items()->create([
            'product_id' => null,
            'description' => 'IP Camera 4MP',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);
        $productsBefore = Product::count();

        $this->actingAs($estimator)->post(route('estimator.requests.answer', $request), [
            'items' => [[
                'id' => $item->id,
                'supplier_id' => $supplier->id,
                'price' => '1.200.000',
                'stock_status' => 'ready',
                'warranty_info' => '1 year',
                'product_mode' => 'new',
                'product' => [
                    'brand' => 'Dahua',
                    'name' => 'IP Camera 4MP',
                    'model' => 'IPC-HFW1431S',
                    'category' => 'barang',
                    'unit' => 'pcs',
                ],
            ]],
        ])->assertSessionHasErrors('items.0.product.name');

        $this->assertSame($productsBefore, Product::count());
        $this->assertNull($item->fresh()->product_id);
        $this->assertNull($item->fresh()->answered_at);
    }

    public function test_queue_lists_latest_activity_first(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');

        $older = $this->makeRequest($sales, [
            'customer_id' => $this->customer('PT Antrean Lama')->id,
            'status' => 'answered',
        ]);
        $newer = $this->makeRequest($sales, [
            'customer_id' => $this->customer('PT Antrean Baru')->id,
            'status' => 'answered',
        ]);

        DB::table('estimator_requests')->where('id', $older->id)->update(['updated_at' => now()->subDays(2)]);
        DB::table('estimator_requests')->where('id', $newer->id)->update(['updated_at' => now()]);

        $this->actingAs($estimator)
            ->get(route('estimator.requests.index'))
            ->assertOk()
            ->assertSeeInOrder(['PT Antrean Baru', 'PT Antrean Lama']);
    }

    public function test_request_quantity_must_be_a_whole_number(): void
    {
        $sales = $this->userWithRole('sales');
        $customer = $this->customer('PT Quantity Bulat');

        $this->actingAs($sales)->post(route('estimator.requests.store'), [
            'customer_id' => $customer->id,
            'items' => [[
                'description' => 'Kabel LAN',
                'quantity' => '1.5',
                'unit' => 'meter',
            ]],
        ])->assertSessionHasErrors('items.0.quantity');

        $this->assertSame(0, EstimatorRequest::query()->count());

        $this->actingAs($sales)->post(route('estimator.requests.store'), [
            'customer_id' => $customer->id,
            'items' => [[
                'description' => 'Kabel LAN',
                'quantity' => '2',
                'unit' => 'meter',
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('estimator_request_items', [
            'description' => 'Kabel LAN',
            'quantity' => 2,
            'unit' => 'meter',
        ]);
    }

    public function test_product_form_saves_brand_and_model(): void
    {
        $estimator = $this->userWithRole('estimator');

        $this->actingAs($estimator)->post(route('products.store'), [
            'brand' => 'Axis',
            'name' => 'IP Camera Dome 2MP',
            'model' => 'M3115-LVE',
            'sku' => 'AXIS-M3115',
            'category' => 'barang',
            'unit' => 'pcs',
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'brand' => 'Axis',
            'name' => 'IP Camera Dome 2MP',
            'model' => 'M3115-LVE',
            'sku' => 'AXIS-M3115',
        ]);
    }

    public function test_new_service_product_does_not_require_brand(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create(['name' => 'Vendor Jasa']);
        $request = $this->makeRequest($sales);
        $item = $request->items()->create([
            'product_id' => null,
            'description' => 'Jasa konfigurasi jaringan',
            'quantity' => 1,
            'unit' => 'lot',
        ]);

        $this->actingAs($estimator)->post(route('estimator.requests.answer', $request), [
            'items' => [[
                'id' => $item->id,
                'supplier_id' => $supplier->id,
                'price' => '500.000',
                'stock_status' => 'ready',
                'warranty_info' => 'N/A',
                'product_mode' => 'new',
                'product' => [
                    'name' => 'Jasa Konfigurasi Jaringan',
                    'category' => 'jasa',
                    'unit' => 'lot',
                ],
            ]],
        ])->assertRedirect();

        $item->refresh();
        $product = Product::findOrFail($item->product_id);
        $this->assertNull($product->brand);
        $this->assertSame('jasa', $product->category);
        $this->assertSame('Jasa Konfigurasi Jaringan', $product->name);
    }
}
