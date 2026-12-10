<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarBrandLockupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_sidebar_brand_mark_has_fixed_dimensions_and_wordmark_fades_without_shrinking(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->actingAs($user)
            ->get(route('admin.purchasing.index'))
            ->assertOk()
            ->assertSee('class="sidebar-brand-link group flex min-w-0 items-center gap-2.5"', false)
            ->assertSee('class="sidebar-brand-image"', false)
            ->assertSee('.sidebar .sidebar-brand-link{width:max-content;flex:0 0 auto;white-space:nowrap}', false)
            ->assertSee('.sidebar .sidebar-brand-image{display:block;width:2rem;height:2rem;max-width:none;flex:none;object-fit:contain}', false)
            ->assertSee('html.sidebar-collapsed .sidebar .sidebar-brand-wordmark{', false)
            ->assertSee('max-width:16rem;', false)
            ->assertSee('transition:opacity 100ms ease,transform 100ms ease;', false);
    }
}
