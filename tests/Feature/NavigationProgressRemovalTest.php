<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bar progres navigasi biru dihapus dari layout, dan transisi panel tab
 * memakai skala gerak resmi (DESIGN_SYSTEM Bab 4.1).
 */
class NavigationProgressRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_layout_no_longer_renders_navigation_progress_bar(): void
    {
        $sales = User::factory()->create();
        $sales->assignRole('sales');

        $this->actingAs($sales)
            ->get(route('sales.requests.index'))
            ->assertOk()
            ->assertDontSee('navigate-progress', false);
    }

    public function test_tab_panel_animation_uses_motion_scale(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('@keyframes tab-panel-in', $css);
        $this->assertStringContainsString('.tab-panel-enter', $css);
        $this->assertStringContainsString('var(--motion-slow)', $css);
        $this->assertStringContainsString('var(--motion-ease-ui)', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
    }

    public function test_livewire_builtin_navigation_bar_is_hidden(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression(
            '/#nprogress\s*\{[^}]*display:\s*none\s*!important;/s',
            $css
        );
    }
}
