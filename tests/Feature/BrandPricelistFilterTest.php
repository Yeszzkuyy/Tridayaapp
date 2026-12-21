<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\BrandSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BrandPricelistFilterTest extends TestCase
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

    private function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'brand' => 'Cisco',
            'name' => 'Produk '.uniqid(),
            'category' => 'barang',
            'unit' => 'pcs',
            'default_price' => 1000,
            'cost_price' => 600,
            'is_active' => true,
        ], $attributes));
    }

    public function test_brand_seeder_is_idempotent_and_links_companies(): void
    {
        $this->seed(BrandSeeder::class);
        $this->seed(BrandSeeder::class);

        $this->assertSame(15, Brand::count());
        $this->assertSame(8, DB::table('brand_company')->count());

        $cisco = Brand::where('name', 'Cisco')->firstOrFail();
        $this->assertSame('cisco', $cisco->slug);
        $this->assertTrue($cisco->is_active);
        $this->assertSame(['NTI', 'WANI'], $cisco->companyCodes());

        $this->assertSame(
            ['NTI'],
            Brand::where('name', 'Logitech')->firstOrFail()->companyCodes()
        );
        $this->assertSame([], Brand::where('name', 'Hikvision')->firstOrFail()->companyCodes());
    }

    public function test_pt_filter_limits_products_and_brand_options(): void
    {
        $this->seed(BrandSeeder::class);
        $admin = $this->userWithRole('admin');

        $this->product(['brand' => 'Cisco', 'name' => 'Cisco Switch Uji']);
        $this->product(['brand' => 'Logitech', 'name' => 'Logitech Meetup Uji']);
        $this->product(['brand' => 'Hikvision', 'name' => 'Hikvision Kamera Uji']);
        $this->product(['brand' => null, 'name' => 'Produk Tanpa Brand Uji']);

        $this->actingAs($admin)
            ->get(route('products.index', ['pt' => 'NTI']))
            ->assertOk()
            ->assertSee('Cisco Switch Uji')
            ->assertSee('Logitech Meetup Uji')
            ->assertDontSee('Hikvision Kamera Uji')
            ->assertDontSee('Produk Tanpa Brand Uji')
            ->assertViewHas('brandOptions', function (array $options) {
                return array_key_exists('Cisco', $options)
                    && array_key_exists('Logitech', $options)
                    && array_key_exists('__unbranded__', $options)
                    && ! array_key_exists('Hikvision', $options);
            });

        // Cisco juga partner WANI, jadi tetap muncul di filter PT WANI.
        $this->actingAs($admin)
            ->get(route('products.index', ['pt' => 'WANI']))
            ->assertOk()
            ->assertSee('Cisco Switch Uji')
            ->assertDontSee('Logitech Meetup Uji');

        $this->actingAs($admin)
            ->get(route('products.index', ['pt' => 'MGK']))
            ->assertOk()
            ->assertViewHas('brandOptions', function (array $options) {
                return ! array_key_exists('Cisco', $options)
                    && array_key_exists('__unbranded__', $options);
            });
    }

    public function test_brand_category_and_pt_filters_combine_and_persist_on_tabs_and_pagination(): void
    {
        $this->seed(BrandSeeder::class);
        $admin = $this->userWithRole('admin');

        $this->product(['brand' => 'Cisco', 'name' => 'Cisco Barang', 'category' => 'barang']);
        $this->product(['brand' => 'Cisco', 'name' => 'Cisco Software', 'category' => 'software']);
        $this->product(['brand' => 'Logitech', 'name' => 'Logitech Barang', 'category' => 'barang']);
        $this->product(['brand' => null, 'name' => 'Tanpa Brand Software', 'category' => 'software']);

        // Filter gabungan: PT NTI + brand Cisco + kategori software.
        $response = $this->actingAs($admin)->get(route('products.index', [
            'pt' => 'NTI',
            'brand' => 'Cisco',
            'category' => 'software',
            'quick' => 'all',
        ]));

        $response->assertOk()
            ->assertSee('Cisco Software')
            ->assertDontSee('Cisco Barang')
            ->assertDontSee('Tanpa Brand Software');

        // Tab status berikutnya harus membawa filter PT, brand, dan kategori.
        $expectedActiveUrl = route('products.index', [
            'pt' => 'NTI',
            'brand' => 'Cisco',
            'category' => 'software',
            'quick' => 'active',
        ]);
        $response->assertSee($expectedActiveUrl);

        // Unbranded hanya produk yang brand-nya kosong (tanpa PT).
        $this->actingAs($admin)
            ->get(route('products.index', ['brand' => '__unbranded__']))
            ->assertOk()
            ->assertSee('Tanpa Brand Software')
            ->assertDontSee('Cisco Software');

        // Pagination tetap membawa filter.
        for ($i = 1; $i <= 16; $i++) {
            $this->product([
                'brand' => 'Cisco',
                'name' => 'Cisco Pagination '.$i,
                'category' => 'barang',
            ]);
        }

        $paged = $this->actingAs($admin)->get(route('products.index', [
            'pt' => 'NTI',
            'brand' => 'Cisco',
            'category' => 'barang',
        ]));

        $paged->assertOk()
            ->assertSee('pt=NTI', false)
            ->assertSee('brand=Cisco', false)
            ->assertSee('category=barang', false);
    }
}
