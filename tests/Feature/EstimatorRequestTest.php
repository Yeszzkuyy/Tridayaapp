<?php

namespace Tests\Feature;

use App\Http\Controllers\NotificationController;
use App\Models\Customer;
use App\Models\EstimatorRequest;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductPriceLog;
use App\Models\Proposal;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\EstimatorRequestAnsweredNotification;
use App\Notifications\EstimatorRequestCreatedNotification;
use App\Notifications\EstimatorRequestRevisionNotification;
use App\Notifications\PurchasingHandoffNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Tests\TestCase;

class EstimatorRequestTest extends TestCase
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

    private function customer(string $name = 'PT Estimator Test'): Customer
    {
        return Customer::create(['name' => $name]);
    }

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Produk Estimator '.uniqid(),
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

    public function test_sales_can_open_create_form(): void
    {
        $sales = $this->userWithRole('sales');

        $this->actingAs($sales)
            ->get(route('estimator.requests.create'))
            ->assertOk()
            ->assertSee('New Product Price Request')
            ->assertSee('Requested Items');
    }

    public function test_request_detail_page_renders_for_estimator_and_owner(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $otherSales = $this->userWithRole('sales');
        $request = $this->makeRequest($sales, [
            'customer_id' => $this->customer('PT Detail Estimator')->id,
        ]);
        $request->items()->create([
            'description' => 'Kamera Detail',
            'quantity' => 2,
            'unit' => 'pcs',
        ]);

        $this->actingAs($estimator)
            ->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee('PT Detail Estimator')
            ->assertSee('Kamera Detail')
            ->assertSee(__('Send Prices'));

        $this->actingAs($sales)
            ->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee('Kamera Detail')
            ->assertDontSee(__('Send Prices'));

        $this->actingAs($otherSales)
            ->get(route('estimator.requests.show', $request))
            ->assertForbidden();
    }

    public function test_estimator_notifications_appear_in_notification_center(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $request = $this->makeRequest($sales);

        $estimator->notify(new EstimatorRequestCreatedNotification($request));
        $sales->notify(new EstimatorRequestAnsweredNotification($request));

        $estimatorItems = collect(NotificationController::itemsFor($estimator))->keyBy('type');
        $this->assertArrayHasKey('estimator_request_created', $estimatorItems);
        $this->assertSame(__('Estimator'), $estimatorItems['estimator_request_created']['app']);
        $this->assertSame(__('New product price request'), $estimatorItems['estimator_request_created']['title']);

        $salesItems = collect(NotificationController::itemsFor($sales))->keyBy('type');
        $this->assertArrayHasKey('estimator_request_answered', $salesItems);
        $this->assertSame(__('Product price reply is available'), $salesItems['estimator_request_answered']['title']);
    }

    public function test_sales_creates_product_price_request_with_items(): void
    {
        Notification::fake();
        Storage::fake('private');

        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $customer = $this->customer('PT Request Produk');
        $product = $this->product(['name' => 'Kamera Request']);

        $this->actingAs($sales)->post(route('estimator.requests.store'), [
            'customer_id' => $customer->id,
            'notes' => 'Mohon harga terbaik.',
            'attachment' => UploadedFile::fake()->create('boq.pdf', 100, 'application/pdf'),
            'items' => [
                ['product_id' => $product->id, 'description' => 'Kamera Request', 'quantity' => 2, 'unit' => 'pcs'],
                ['product_id' => null, 'description' => 'Jasa konfigurasi', 'quantity' => 1, 'unit' => 'lot'],
            ],
        ])->assertRedirect();

        $request = EstimatorRequest::with('items')->firstOrFail();
        $this->assertSame($customer->id, $request->customer_id);
        $this->assertSame($sales->id, $request->requested_by);
        $this->assertSame('submitted', $request->status);
        $this->assertCount(2, $request->items);
        $this->assertNotNull($request->attachment_path);
        Storage::disk('private')->assertExists($request->attachment_path);
        Notification::assertSentTo($estimator, EstimatorRequestCreatedNotification::class);
    }

    public function test_sales_queue_only_shows_own_requests_and_estimator_sees_all(): void
    {
        $salesA = $this->userWithRole('sales');
        $salesB = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');

        $this->makeRequest($salesA, ['customer_id' => $this->customer('PT Punya A')->id]);
        $this->makeRequest($salesB, ['customer_id' => $this->customer('PT Punya B')->id]);

        $this->actingAs($salesA)
            ->get(route('estimator.requests.index'))
            ->assertRedirect(route('sales.requests.index', ['tab' => 'product-price']));

        $this->actingAs($salesA)
            ->get(route('sales.requests.index', ['tab' => 'product-price']))
            ->assertOk()
            ->assertSee('PT Punya A')
            ->assertDontSee('PT Punya B');

        $this->actingAs($estimator)
            ->get(route('estimator.requests.index'))
            ->assertOk()
            ->assertSee('PT Punya A')
            ->assertSee('PT Punya B');
    }

    public function test_estimator_answers_items_and_updates_product_cost(): void
    {
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create(['name' => 'Vendor Estimator']);
        $product = $this->product(['name' => 'Switch Estimator', 'cost_price' => 600000, 'default_price' => 1000000]);
        $request = $this->makeRequest($sales, [
            'customer_id' => $this->customer('PT Jawab Harga')->id,
            'status' => 'submitted',
        ]);
        $productItem = $request->items()->create([
            'product_id' => $product->id,
            'description' => 'Switch Estimator',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);
        $manualItem = $request->items()->create([
            'product_id' => null,
            'description' => 'Jasa konfigurasi',
            'quantity' => 1,
            'unit' => 'lot',
        ]);

        $this->actingAs($estimator)->post(route('estimator.requests.answer', $request), [
            'items' => [
                [
                    'id' => $productItem->id,
                    'supplier_id' => $supplier->id,
                    'price' => '725.000',
                    'stock_status' => 'ready',
                    'stock_eta' => 'stale estimate',
                    'warranty_info' => '1 year distributor',
                    'valid_until' => '2026-12-31',
                    'notes' => 'Ready',
                ],
                [
                    'id' => $manualItem->id,
                    'supplier_id' => $supplier->id,
                    'price' => '150.000',
                    'stock_status' => 'indent',
                    'stock_eta' => '2 weeks',
                    'warranty_info' => 'N/A',
                    'notes' => 'Jasa',
                ],
            ],
        ])->assertRedirect();

        $request->refresh();
        $this->assertSame('answered', $request->status);
        $this->assertSame($estimator->id, $request->handled_by);

        $productItem->refresh();
        $this->assertSame(725000.0, (float) $productItem->price);
        $this->assertSame($supplier->id, $productItem->supplier_id);
        $this->assertSame('ready', $productItem->stock_status);
        $this->assertNull($productItem->stock_eta);
        $this->assertSame('1 year distributor', $productItem->warranty_info);
        $this->assertSame('2026-12-31', $productItem->valid_until?->format('Y-m-d'));
        $this->assertSame('answered', $productItem->status);

        $manualItem->refresh();
        $this->assertSame(150000.0, (float) $manualItem->price);
        $this->assertSame('indent', $manualItem->stock_status);
        $this->assertSame('2 weeks', $manualItem->stock_eta);

        $this->assertSame(725000.0, (float) $product->fresh()->cost_price);
        $this->assertSame(1000000.0, (float) $product->fresh()->default_price);
        $this->assertDatabaseHas('product_price_logs', [
            'product_id' => $product->id,
            'estimator_request_item_id' => $productItem->id,
            'price' => 725000,
            'price_type' => 'cost',
            'stock_status' => 'ready',
            'warranty_info' => '1 year distributor',
        ]);
        $this->assertDatabaseMissing('product_price_logs', [
            'estimator_request_item_id' => $manualItem->id,
        ]);

        Notification::assertSentTo($sales, EstimatorRequestAnsweredNotification::class);
    }

    public function test_ajax_answer_returns_json_and_consumes_flash(): void
    {
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create(['name' => 'Vendor Jawab Cepat']);
        $request = $this->makeRequest($sales, ['status' => 'submitted']);
        $item = $request->items()->create([
            'description' => 'Item Jawab Cepat',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);

        $response = $this->actingAs($estimator)
            ->from(route('estimator.requests.show', $request))
            ->withHeaders([
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->post(route('estimator.requests.answer', $request), [
                'items' => [[
                    'id' => $item->id,
                    'supplier_id' => $supplier->id,
                    'price' => '125.000',
                    'stock_status' => 'ready',
                    'warranty_info' => '1 year',
                ]],
            ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'variant' => 'success',
                'message' => __('Prices sent to Sales for review.'),
            ])
            ->assertJsonStructure(['redirect']);

        $this->assertStringContainsString(
            route('estimator.requests.show', $request),
            $response->json('redirect')
        );
        // Flash dibaca middleware dan dihapus supaya tidak tampil dua kali.
        $response->assertSessionMissing('success');

        $this->assertSame('answered', $request->fresh()->status);
    }

    public function test_estimator_pages_are_marked_for_instant_save(): void
    {
        $sales = $this->userWithRole('sales');

        $this->actingAs($sales)
            ->get(route('estimator.requests.create'))
            ->assertOk()
            ->assertSee('data-instant-save="1"', false)
            ->assertSee('data-saving-label', false);

        $this->actingAs($sales)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-instant-save="1"', false);
    }

    public function test_answer_requires_supplier_stock_and_warranty(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $request = $this->makeRequest($sales);
        $item = $request->items()->create([
            'description' => 'Item Validasi',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);

        $this->actingAs($estimator)->post(route('estimator.requests.answer', $request), [
            'items' => [[
                'id' => $item->id,
                'price' => 100000,
            ]],
        ])->assertSessionHasErrors([
            'items.0.supplier_id',
            'items.0.stock_status',
            'items.0.warranty_info',
        ]);

        $this->assertSame('submitted', $request->fresh()->status);
    }

    public function test_indent_item_requires_stock_estimate(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create(['name' => 'Vendor Indent']);
        $request = $this->makeRequest($sales);
        $item = $request->items()->create([
            'description' => 'Item Indent',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);

        $this->actingAs($estimator)->post(route('estimator.requests.answer', $request), [
            'items' => [[
                'id' => $item->id,
                'supplier_id' => $supplier->id,
                'price' => 100000,
                'stock_status' => 'indent',
                'warranty_info' => '1 year',
            ]],
        ])->assertSessionHasErrors('items.0.stock_eta');
    }

    public function test_sales_accepts_answered_prices(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $request = $this->makeRequest($sales, ['status' => 'answered']);
        $item = $request->items()->create([
            'description' => 'Item Accept',
            'quantity' => 1,
            'unit' => 'pcs',
            'price' => 100000,
            'status' => 'answered',
        ]);

        $this->actingAs($sales)
            ->post(route('estimator.requests.accept', $request))
            ->assertRedirect();

        $this->assertSame('completed', $request->fresh()->status);
        $this->assertNotNull($request->fresh()->completed_at);
        $this->assertSame('accepted', $item->fresh()->status);
    }

    public function test_sales_requests_revision(): void
    {
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $request = $this->makeRequest($sales, ['status' => 'answered']);
        $item = $request->items()->create([
            'description' => 'Item Revisi',
            'quantity' => 1,
            'unit' => 'pcs',
            'price' => 100000,
            'status' => 'answered',
        ]);

        $this->actingAs($sales)->post(route('estimator.requests.revision', $request), [
            'reason' => 'Harga masih di atas target.',
        ])->assertRedirect();

        // Double submit harus aman: revisi sudah terkirim, bukan 422.
        $this->actingAs($sales)->post(route('estimator.requests.revision', $request), [
            'reason' => 'Harga masih di atas target.',
        ])->assertRedirect()->assertSessionHas('success');

        $request->refresh();
        $this->assertSame('revision', $request->status);
        $this->assertSame('Harga masih di atas target.', $request->revision_reason);
        $this->assertNotNull($request->revision_requested_at);
        $this->assertSame('revision', $item->fresh()->status);
        Notification::assertSentTo($estimator, EstimatorRequestRevisionNotification::class);

        $this->actingAs($estimator)->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee(__('Revision Required'))
            ->assertSee('Harga masih di atas target.')
            ->assertSee(__('Send Prices'));
    }

    public function test_sales_cancels_request_and_keeps_previous_status(): void
    {
        $sales = $this->userWithRole('sales');
        $request = $this->makeRequest($sales, ['status' => 'in_progress']);
        $request->items()->create([
            'description' => 'Item Sebagian Dijawab',
            'quantity' => 1,
            'unit' => 'pcs',
            'price' => 100000,
            'status' => 'answered',
        ]);

        $this->actingAs($sales)
            ->post(route('estimator.requests.cancel', $request))
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('cancelled', $request->status);
        $this->assertSame('in_progress', $request->status_before_cancel);
    }

    public function test_sales_restores_cancelled_request_to_previous_status(): void
    {
        $sales = $this->userWithRole('sales');
        $request = $this->makeRequest($sales, [
            'status' => 'cancelled',
            'status_before_cancel' => 'revision',
        ]);

        $this->actingAs($sales)
            ->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee(__('Restore Request'));

        $this->actingAs($sales)
            ->post(route('estimator.requests.restore', $request))
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('revision', $request->status);
        $this->assertNull($request->status_before_cancel);
    }

    public function test_restore_infers_previous_status_for_legacy_cancelled_request(): void
    {
        $sales = $this->userWithRole('sales');
        $request = $this->makeRequest($sales, ['status' => 'cancelled']);
        $request->items()->create([
            'description' => 'Item Lama Sudah Dijawab',
            'quantity' => 1,
            'unit' => 'pcs',
            'price' => 100000,
            'status' => 'answered',
        ]);

        $this->actingAs($sales)
            ->post(route('estimator.requests.restore', $request))
            ->assertRedirect();

        $this->assertSame('answered', $request->fresh()->status);
    }

    public function test_restore_is_rejected_when_request_is_not_cancelled(): void
    {
        $sales = $this->userWithRole('sales');
        $request = $this->makeRequest($sales, ['status' => 'answered']);

        $this->actingAs($sales)
            ->post(route('estimator.requests.restore', $request))
            ->assertForbidden();

        $this->assertSame('answered', $request->fresh()->status);
    }

    public function test_other_sales_cannot_restore_cancelled_request(): void
    {
        $sales = $this->userWithRole('sales');
        $otherSales = $this->userWithRole('sales');
        $request = $this->makeRequest($sales, [
            'status' => 'cancelled',
            'status_before_cancel' => 'answered',
        ]);

        $this->actingAs($otherSales)
            ->post(route('estimator.requests.restore', $request))
            ->assertForbidden();

        $this->assertSame('cancelled', $request->fresh()->status);
    }

    public function test_estimator_queue_separates_new_requests_with_process_action(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $newRequest = $this->makeRequest($sales, [
            'customer_id' => $this->customer('PT Antrean Baru')->id,
        ]);
        $newRequest->items()->create([
            'description' => 'Kamera Antrean',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);
        $answered = $this->makeRequest($sales, [
            'customer_id' => $this->customer('PT Sudah Dikerjakan')->id,
            'status' => 'answered',
        ]);
        $answered->items()->create([
            'description' => 'Kamera Selesai',
            'quantity' => 1,
            'unit' => 'pcs',
            'price' => 100000,
            'status' => 'answered',
        ]);

        $this->actingAs($estimator)->get(route('estimator.requests.index'))
            ->assertOk()
            ->assertSee(__('New Requests'))
            ->assertSee('PT Antrean Baru')
            ->assertSee(__('Process Request'))
            ->assertSee('PT Sudah Dikerjakan');
    }

    public function test_estimator_updates_cost_price_from_pricelist_without_touching_selling_price(): void
    {
        $estimator = $this->userWithRole('estimator');
        $sales = $this->userWithRole('sales');
        $supplier = Supplier::create(['name' => 'Vendor Pricelist Baru']);
        $product = $this->product([
            'name' => 'Kamera Pricelist Baru',
            'cost_price' => 600000,
            'default_price' => 1000000,
        ]);

        ProductPriceLog::create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'price' => 600000,
            'price_type' => 'cost',
            'currency' => 'IDR',
            'stock_status' => 'ready',
            'warranty_info' => '1 year',
            'updated_by' => $estimator->id,
        ]);

        $this->actingAs($estimator)->get(route('products.price.edit', $product))
            ->assertOk()
            ->assertSee(__('Update Cost Price'))
            ->assertSee('value="600.000"', false)
            ->assertSee('data-no-loader', false);

        $this->actingAs($estimator)->post(route('products.price.update', $product), [
            'supplier_id' => $supplier->id,
            'price' => '555.000',
            'stock_status' => 'indent',
            'stock_eta' => '3 weeks',
            'warranty_info' => '1 year distributor',
            'valid_until' => '2027-01-31',
            'notes' => 'Update vendor',
        ])->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertSame(555000.0, (float) $product->cost_price);
        $this->assertSame(1000000.0, (float) $product->default_price);

        $log = ProductPriceLog::where('product_id', $product->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('cost', $log->price_type);
        $this->assertNull($log->estimator_request_item_id);
        $this->assertSame($supplier->id, $log->supplier_id);
        $this->assertSame('2027-01-31', $log->valid_until?->format('Y-m-d'));
        $this->assertSame($estimator->id, $log->updated_by);

        $this->actingAs($sales)->get(route('products.price.edit', $product))->assertForbidden();
    }

    public function test_answered_request_shows_edit_prices_instead_of_send_button(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $request = $this->makeRequest($sales, ['status' => 'answered']);
        $request->items()->create([
            'description' => 'Kamera Edit',
            'quantity' => 1,
            'unit' => 'pcs',
            'price' => 90000,
            'status' => 'answered',
        ]);

        $this->actingAs($estimator)->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee(__('Edit Prices'))
            ->assertSee('style="display: none"', false);
    }

    public function test_answered_request_uses_emerald_alert_and_neutral_edit_button(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $request = $this->makeRequest($sales, ['status' => 'answered']);

        $html = $this->actingAs($estimator)->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Prices have been submitted to Sales.', $html);
        $this->assertStringContainsString('bg-emerald-500/[0.07]', $html);
        $this->assertStringContainsString('x-on:click="editing = true"', $html);
        $this->assertStringContainsString('text-slate-200 bg-slate-800/80', $html);
        $this->assertStringNotContainsString('This request has already been answered', $html);
    }

    public function test_estimator_can_open_supplier_directory_but_sales_cannot(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        Supplier::create([
            'name' => 'Vendor Kontak',
            'contact_person' => 'Budi',
            'phone' => '08123456789',
            'email' => 'budi@vendor.test',
        ]);

        $this->actingAs($estimator)->get(route('estimator.suppliers'))
            ->assertOk()
            ->assertSee('Vendor Kontak')
            ->assertSee('Budi')
            ->assertSee('budi@vendor.test');

        $this->actingAs($sales)->get(route('estimator.suppliers'))->assertForbidden();
    }

    public function test_customer_po_notifications_are_hidden_from_estimator(): void
    {
        $estimator = $this->userWithRole('estimator');

        $estimator->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => PurchasingHandoffNotification::class,
            'data' => ['type' => 'purchasing_handoff', 'title' => 'PT PO Lama'],
            'read_at' => null,
        ]);

        $this->assertSame([], NotificationController::itemsFor($estimator));
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_estimator_sees_pricelist_title_and_active_badge(): void
    {
        $estimator = $this->userWithRole('estimator');
        $product = $this->product(['name' => 'Kamera Pricelist']);
        $supplier = Supplier::create(['name' => 'Vendor Pricelist']);

        ProductPriceLog::create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'price' => 450000,
            'price_type' => 'cost',
            'currency' => 'IDR',
            'stock_status' => 'ready',
            'warranty_info' => '1 year',
            'valid_until' => '2026-12-31',
            'updated_by' => $estimator->id,
        ]);

        $this->actingAs($estimator)->get(route('products.index'))
            ->assertOk()
            ->assertSee(__('Pricelist'))
            ->assertSee('Vendor Pricelist')
            ->assertSee(__('Active'));
    }

    public function test_pricelist_shows_needs_recheck_badge_when_valid_until_is_missing(): void
    {
        $estimator = $this->userWithRole('estimator');
        $product = $this->product(['name' => 'Kamera Tanpa Masa Berlaku']);
        $supplier = Supplier::create(['name' => 'Vendor Tanpa Masa']);

        ProductPriceLog::create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'price' => 450000,
            'price_type' => 'cost',
            'currency' => 'IDR',
            'stock_status' => 'ready',
            'warranty_info' => '1 year',
            'valid_until' => null,
            'updated_by' => $estimator->id,
        ]);

        $this->actingAs($estimator)->get(route('products.index'))
            ->assertOk()
            ->assertSee(__('Needs Recheck'));
    }

    public function test_pricelist_shows_expired_badge_when_valid_until_is_past(): void
    {
        $estimator = $this->userWithRole('estimator');
        $product = $this->product(['name' => 'Kamera Kadaluarsa']);
        $supplier = Supplier::create(['name' => 'Vendor Lama']);

        ProductPriceLog::create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'price' => 450000,
            'price_type' => 'cost',
            'currency' => 'IDR',
            'stock_status' => 'ready',
            'warranty_info' => '1 year',
            'valid_until' => '2026-01-10',
            'updated_by' => $estimator->id,
        ]);

        $this->actingAs($estimator)->get(route('products.index'))
            ->assertOk()
            ->assertSee(__('Expired'));
    }

    public function test_detail_shows_whatsapp_generator_keep_buttons_and_use_last_price(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create([
            'name' => 'PT Distributor Utama',
            'contact_person' => 'Rina',
            'phone' => '08129876543',
        ]);
        $product = $this->product(['name' => 'NVR 16 Channel']);

        ProductPriceLog::create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'price' => 3200000,
            'price_type' => 'cost',
            'currency' => 'IDR',
            'stock_status' => 'ready',
            'warranty_info' => '2 years official',
            'valid_until' => '2026-12-31',
            'updated_by' => $estimator->id,
        ]);

        $request = $this->makeRequest($sales, ['status' => 'submitted']);
        $request->items()->create([
            'product_id' => $product->id,
            'description' => 'NVR 16 Channel',
            'quantity' => 2,
            'unit' => 'unit',
        ]);

        $this->actingAs($estimator)
            ->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee(__('Ask Supplier via WhatsApp'))
            ->assertSee(__('Use Last Price'))
            ->assertSee(__('+3 Days'))
            ->assertSee(__('+1 Week'))
            ->assertSee(__('+2 Weeks'))
            ->assertSee(__('+1 Month'))
            ->assertSee('onclick="useLastPrice(0,', false)
            ->assertSee('data-no-loader', false)
            ->assertSee('data-searchable="1"', false)
            ->assertDontSee('data-loading-text');
    }

    public function test_show_page_provides_active_suppliers_for_whatsapp_inquiry(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create([
            'name' => 'Distributor Baru',
            'contact_person' => 'Dewi',
            'phone' => '08120001111',
        ]);
        $request = $this->makeRequest($sales);
        $request->items()->create([
            'description' => 'Kamera Baru',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);

        $response = $this->actingAs($estimator)->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee(__('Ask Supplier via WhatsApp'))
            ->assertSee('Distributor Baru');

        $response->assertViewHas('allSuppliers', fn ($suppliers) => $suppliers->contains('id', $supplier->id));
    }

    public function test_estimator_detail_has_apply_all_valid_until_button_and_sales_back_url(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $request = $this->makeRequest($sales);
        $request->items()->create([
            'description' => 'Kamera Back',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);

        $this->actingAs($estimator)->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee(__('Apply Valid Until to All'));

        $this->actingAs($sales)->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertViewHas('backUrl', route('sales.requests.index', ['tab' => 'product-price']));
    }

    public function test_create_form_is_full_width_with_searchable_picker_and_queue_has_export_button(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');

        $this->actingAs($sales)
            ->get(route('estimator.requests.create'))
            ->assertOk()
            ->assertDontSee('max-w-4xl')
            ->assertSee(__('What do you need?'))
            ->assertSee(__('Pick from catalog'))
            ->assertSee(__('Linked to catalog'))
            ->assertSee(__('Add Another Item'))
            ->assertDontSee(__('Catalog Product (Optional)'))
            ->assertSee('text-sm', false)
            ->assertSee('@keydown.arrow-down', false)
            ->assertSee('moveActive', false)
            // x-data dibaca Alpine sebagai ekspresi JS: kutip ganda di dalam
            // template literal akan memotong atribut dan mematikan Add Item.
            ->assertSee("data-product-menu='\${index}'", false);

        $this->actingAs($estimator)
            ->get(route('estimator.requests.index'))
            ->assertOk()
            ->assertSee(__('Export Excel'));
    }

    public function test_attachment_uses_original_name_and_size_with_fallback_for_old_files(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $request = $this->makeRequest($sales, [
            'attachment_path' => 'estimator-requests/hash-name.xlsx',
            'attachment_name' => 'BOQ_Project_A.xlsx',
            'attachment_size' => 250880,
        ]);

        $this->actingAs($estimator)
            ->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee('BOQ_Project_A.xlsx')
            ->assertSee(Number::fileSize(250880))
            ->assertDontSee('hash-name.xlsx');

        $oldRequest = $this->makeRequest($sales, [
            'attachment_path' => 'estimator-requests/old-hash.xlsx',
        ]);

        $this->actingAs($estimator)
            ->get(route('estimator.requests.show', $oldRequest))
            ->assertOk()
            ->assertSee(__('Old file name not recorded'))
            ->assertDontSee('old-hash.xlsx');
    }

    public function test_detail_uses_company_color_and_total_cost_markup(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $customer = $this->customer('PT Warna Company');
        $customer->update(['pt_group' => 'NTI']);
        $request = $this->makeRequest($sales, ['customer_id' => $customer->id]);
        $request->items()->create([
            'description' => 'Kamera Warna',
            'quantity' => 2,
            'unit' => 'pcs',
            'price' => 100000,
            'status' => 'pending',
        ]);

        $this->actingAs($estimator)
            ->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee('NTI')
            ->assertSee('bg-sky-500')
            ->assertSee('data-glide-mount', false)
            ->assertSee(__('Select supplier'))
            ->assertSee(__('Estimated Total Cost'))
            ->assertSee('id="estimator-total-cost"', false)
            ->assertSee('px-5 py-3 text-center', false);
    }

    public function test_sales_cannot_answer_and_estimator_cannot_accept(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $supplier = Supplier::create(['name' => 'Vendor Akses']);
        $request = $this->makeRequest($sales);
        $item = $request->items()->create([
            'description' => 'Item Akses',
            'quantity' => 1,
            'unit' => 'pcs',
        ]);

        $this->actingAs($sales)->post(route('estimator.requests.answer', $request), [
            'items' => [[
                'id' => $item->id,
                'supplier_id' => $supplier->id,
                'price' => 100000,
                'stock_status' => 'ready',
                'warranty_info' => '1 year',
            ]],
        ])->assertForbidden();

        $this->actingAs($estimator)
            ->post(route('estimator.requests.accept', $request))
            ->assertForbidden();
    }

    public function test_estimator_export_and_sales_forbidden(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $this->makeRequest($sales, [
            'customer_id' => $this->customer('PT Export Estimator')->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->actingAs($estimator)
            ->get(route('estimator.requests.export-excel'))
            ->assertOk();

        $this->actingAs($sales)
            ->get(route('estimator.requests.export-excel'))
            ->assertForbidden();
    }

    public function test_price_history_is_visible_to_estimator_only(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $product = $this->product(['name' => 'Produk History']);
        $supplier = Supplier::create(['name' => 'Vendor History']);
        $request = $this->makeRequest($sales, ['status' => 'answered']);
        $item = $request->items()->create([
            'product_id' => $product->id,
            'description' => 'Produk History',
            'quantity' => 1,
            'unit' => 'pcs',
            'status' => 'answered',
        ]);
        ProductPriceLog::create([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'price' => 700000,
            'price_type' => 'cost',
            'currency' => 'IDR',
            'stock_status' => 'ready',
            'warranty_info' => '1 year',
            'estimator_request_item_id' => $item->id,
            'updated_by' => $estimator->id,
        ]);

        $this->actingAs($estimator)
            ->get(route('estimator.price-history'))
            ->assertOk()
            ->assertSee('Produk History')
            ->assertSee('700.000');

        $this->actingAs($sales)
            ->get(route('estimator.price-history'))
            ->assertForbidden();
    }

    public function test_queue_links_to_every_new_request_beyond_the_card_limit(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $customer = $this->customer('PT Antrean Panjang');

        for ($i = 1; $i <= 13; $i++) {
            EstimatorRequest::create([
                'customer_id' => $customer->id,
                'requested_by' => $sales->id,
                'status' => 'submitted',
                'notes' => 'Request '.$i,
            ]);
        }

        $response = $this->actingAs($estimator)->get(route('estimator.requests.index'));
        $response->assertOk();
        $this->assertCount(12, $response->viewData('newRequests'));
        $this->assertSame(13, $response->viewData('newRequestsTotal'));
        $response->assertSee(route('estimator.requests.index', ['status' => 'submitted']));

        $filtered = $this->actingAs($estimator)->get(route('estimator.requests.index', ['status' => 'submitted']));
        $filtered->assertOk();
        $this->assertSame(13, $filtered->viewData('requests')->total());
    }

    public function test_create_form_prefills_items_from_selected_quotation(): void
    {
        $sales = $this->userWithRole('sales');
        $customer = $this->customer('PT Prefill Quotation');
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'assigned_to' => $sales->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
        ]);
        $proposal = Proposal::create([
            'lead_id' => $lead->id,
            'proposal_number' => 'Q/PREFILL/0001',
            'created_by' => $sales->id,
            'proposal_date' => now(),
            'customer' => $customer->name,
            'status' => 'draft',
        ]);
        $proposal->items()->create([
            'description' => 'Kamera Prefill',
            'quantity' => 3,
            'unit' => 'unit',
            'unit_price' => 500000,
            'discount' => 0,
            'subtotal' => 1500000,
        ]);
        $proposal->items()->create([
            'description' => 'Instalasi Prefill',
            'quantity' => 1,
            'unit' => 'paket',
            'unit_price' => 750000,
            'discount' => 0,
            'subtotal' => 750000,
        ]);

        $this->actingAs($sales)
            ->get(route('estimator.requests.create', [
                'proposal_id' => $proposal->id,
                'customer_id' => $customer->id,
                'lead_id' => $lead->id,
            ]))
            ->assertOk()
            ->assertSee('Kamera Prefill')
            ->assertSee('Instalasi Prefill')
            ->assertSee('\\u0022quantity\\u0022:3', false);
    }

    public function test_quotation_page_links_to_a_fully_prefilled_request(): void
    {
        $sales = $this->userWithRole('sales');
        $customer = $this->customer('PT Link Prefill');
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'assigned_to' => $sales->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
        ]);
        $proposal = Proposal::create([
            'lead_id' => $lead->id,
            'proposal_number' => 'Q/LINK/0001',
            'created_by' => $sales->id,
            'proposal_date' => now(),
            'customer' => $customer->name,
            'status' => 'draft',
        ]);
        $proposal->items()->create([
            'description' => 'Kamera Link Prefill',
            'quantity' => 2,
            'unit' => 'unit',
            'unit_price' => 500000,
            'discount' => 0,
            'subtotal' => 1000000,
        ]);

        $response = $this->actingAs($sales)->get(route('sales.proposals.show', $proposal));
        $response->assertOk()
            ->assertSee('Quotation Items')
            ->assertSee('Request Product Price');

        $html = $response->getContent();
        preg_match('/href="([^"]*proposal_id='.$proposal->id.'[^"]*)"/', $html, $matches);
        $this->assertNotEmpty($matches, 'Link Request Product Price tidak ditemukan.');

        // Link harus membawa ketiga parameter tanpa escape ganda, supaya
        // item quotation ikut terisi di form request.
        $href = html_entity_decode($matches[1]);
        $this->assertStringContainsString('customer_id='.$customer->id, $href);
        $this->assertStringContainsString('lead_id='.$lead->id, $href);
        $this->assertStringContainsString('proposal_id='.$proposal->id, $href);
        $this->assertStringNotContainsString('&amp;', $href);
    }

    public function test_detail_page_asks_for_confirmation_before_sending_prices(): void
    {
        $sales = $this->userWithRole('sales');
        $estimator = $this->userWithRole('estimator');
        $request = $this->makeRequest($sales, ['status' => 'in_progress']);
        $request->items()->create([
            'description' => 'Kamera Konfirmasi',
            'quantity' => 1,
            'unit' => 'pcs',
            'status' => 'pending',
        ]);

        $this->actingAs($estimator)
            ->get(route('estimator.requests.show', $request))
            ->assertOk()
            ->assertSee('Send prices to Sales?');
    }
}
