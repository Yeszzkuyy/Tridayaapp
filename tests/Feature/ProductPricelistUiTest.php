<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductPriceLog;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPricelistUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->travelTo(now()->setDate(2026, 11, 19)->setTime(12, 0));
    }

    private function product(string $name, array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => $name,
            'category' => 'barang',
            'unit' => 'pcs',
            'default_price' => 1_000_000,
            'cost_price' => 600_000,
            'is_active' => true,
            'status' => Product::STATUS_APPROVED,
        ], $attributes));
    }

    private function costLog(Product $product, ?string $validUntil, array $attributes = []): ProductPriceLog
    {
        $supplier = $attributes['supplier'] ?? Supplier::create([
            'name' => 'Supplier '.$product->name,
        ]);
        unset($attributes['supplier']);

        return ProductPriceLog::create(array_merge([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'price' => $product->cost_price,
            'price_type' => 'cost',
            'currency' => 'IDR',
            'stock_status' => 'ready',
            'warranty_info' => '1 year',
            'valid_until' => $validUntil,
            'updated_by' => User::factory()->create()->id,
        ], $attributes));
    }

    public function test_estimator_pricelist_shows_price_statuses_without_selling_price_or_margin(): void
    {
        $estimator = User::factory()->create()->assignRole('estimator');

        $this->costLog(
            $this->product('Router Active', ['default_price' => 1_000_000, 'cost_price' => 600_000]),
            '2027-01-10',
        );
        $this->costLog(
            $this->product('Router Expiring', ['default_price' => 400_000, 'cost_price' => 500_000]),
            '2026-11-29',
        );
        $this->costLog($this->product('Router Expired'), '2026-11-18');
        $this->costLog($this->product('Router No Validity'), null);
        $this->product('Router No History');

        $this->actingAs($estimator)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee(__('Pricelist'))
            ->assertSee(__('All Products'))
            ->assertSee(__('Active'))
            ->assertSee(__('Needs Recheck'))
            ->assertSee(__('Expiring Soon'))
            ->assertSee('29 Nov 2026')
            ->assertSee(route('products.bulk-price'))
            ->assertDontSee(__('Negative Margin'))
            ->assertDontSee(__('Selling Price'))
            ->assertDontSee(__('Margin Value'));
    }

    public function test_pricelist_status_filter_preserves_search_and_category(): void
    {
        $estimator = User::factory()->create()->assignRole('estimator');
        $matching = $this->product('Fiber Router X', ['category' => 'barang']);
        $otherCategory = $this->product('Fiber Service X', ['category' => 'jasa']);
        $otherSearch = $this->product('Camera Router X', ['category' => 'barang']);
        $this->costLog($matching, '2026-11-29');
        $this->costLog($otherCategory, '2026-11-29');
        $this->costLog($otherSearch, '2026-11-29');

        $this->actingAs($estimator)
            ->get(route('products.index', [
                'search' => 'Fiber',
                'category' => 'barang',
                'status' => 'expiring_soon',
            ]))
            ->assertOk()
            ->assertSee('Fiber Router X')
            ->assertDontSee('Fiber Service X')
            ->assertDontSee('Camera Router X')
            ->assertSee('name="search" value="Fiber"', false);
    }

    public function test_malformed_search_filters_are_ignored_safely(): void
    {
        $estimator = User::factory()->create()->assignRole('estimator');
        $this->product('Router Safe Search');

        $this->actingAs($estimator)
            ->get(route('products.index').'?search%5B%5D=Router&category%5B%5D=barang')
            ->assertOk()
            ->assertSee('Router Safe Search');
    }

    public function test_admin_can_review_margin_using_the_existing_pricing_formula(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $product = $this->product('Negative Margin Router', [
            'default_price' => 800_000,
            'cost_price' => 1_000_000,
        ]);
        $this->costLog($product, '2027-01-10');

        $this->actingAs($admin)
            ->get(route('products.index', ['status' => 'negative_margin']))
            ->assertOk()
            ->assertSee(__('Negative Margin'))
            ->assertSee(__('Margin Value'))
            ->assertSee('Negative Margin Router')
            ->assertSee('-Rp 200.000')
            ->assertSee('-25.0%');
    }
}
