<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Tab Request memakai slider geser resmi (RubberSegment) dengan ikon,
 * badge jumlah, dan fallback tanpa JavaScript.
 */
class RequestHubTabsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function renderTabs(bool $showZero = true): string
    {
        return Blade::render(
            '<x-request-hub-tabs :tabs="$tabs" :active="$active" :counts="$counts" route-name="sales.requests.index" :show-zero="$showZero" />',
            [
                'tabs' => [
                    'inside-sales' => ['label' => 'Inside Sales', 'icon' => 'user'],
                    'price' => ['label' => 'Installation Price', 'icon' => 'receipt'],
                    'engineer' => ['label' => 'Engineer', 'icon' => 'tools'],
                    'product-price' => ['label' => 'Product Price', 'icon' => 'cube'],
                ],
                'active' => 'price',
                'counts' => ['inside-sales' => 3, 'price' => 5, 'engineer' => 0],
                'showZero' => $showZero,
            ]
        );
    }

    public function test_tabs_render_as_rubber_segment_with_icons_and_badges(): void
    {
        $html = $this->renderTabs();

        $this->assertStringContainsString('data-rubber-segment', $html);
        $this->assertStringContainsString('data-mode="navigate"', $html);
        $this->assertStringContainsString('data-active="price"', $html);
        $this->assertStringContainsString('data-size="md"', $html);
        $this->assertStringContainsString('data-radius="12"', $html);

        // Ikon tetap berasal dari <x-icon> lewat template tersembunyi.
        foreach (['user', 'receipt', 'tools', 'cube'] as $icon) {
            $this->assertStringContainsString('data-rs-icon="'.$icon.'"', $html);
        }

        $items = html_entity_decode($html);
        $this->assertStringContainsString('"label":"Inside Sales"', $items);
        $this->assertStringContainsString('"label":"Installation Price"', $items);
        $this->assertStringContainsString('"label":"Engineer"', $items);
        $this->assertStringContainsString('"label":"Product Price"', $items);
        $this->assertStringContainsString('"badge":3', $items);
        $this->assertStringContainsString('"badge":5', $items);
        $this->assertStringContainsString('"badge":0', $items);
        $this->assertStringContainsString('"icon":"receipt"', $items);
        $this->assertStringContainsString(route('sales.requests.index', ['tab' => 'engineer']), $items);
    }

    public function test_tabs_keep_noscript_fallback_with_current_page(): void
    {
        $html = $this->renderTabs();

        $this->assertStringContainsString('<noscript>', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString(route('sales.requests.index', ['tab' => 'price']), $html);
        $this->assertStringContainsString('Installation Price', $html);
    }

    public function test_show_zero_hides_empty_badges_and_page_uses_slider(): void
    {
        $withoutZero = $this->renderTabs(false);
        $items = html_entity_decode($withoutZero);

        $this->assertStringNotContainsString('"badge":0', $items);
        $this->assertStringContainsString('"badge":3', $items);
        $this->assertStringContainsString('"badge":5', $items);

        $sales = User::factory()->create();
        $sales->assignRole('sales');

        $this->actingAs($sales)
            ->get(route('sales.requests.index'))
            ->assertOk()
            ->assertSee('data-rubber-segment', false)
            ->assertSee('data-rs-icon="user"', false)
            ->assertSee('tab-panel-enter', false)
            ->assertSeeText('Installation Price');

        $this->actingAs($sales)
            ->get(route('lead-tasks.index'))
            ->assertOk()
            ->assertSee('tab-panel-enter', false);
    }
}
