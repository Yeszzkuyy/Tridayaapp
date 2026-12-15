<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Panel tab Teknisi memakai animasi masuk resmi saat ganti tab. */
class TabPanelMotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_request_and_sizing_panels_use_enter_animation(): void
    {
        $technician = $this->makeUserWithRole([], 'technician');

        $this->actingAs($technician)
            ->get(route('teknisi.requests.index'))
            ->assertOk()
            ->assertSee('tab-panel-enter', false);

        $this->actingAs($technician)
            ->get(route('teknisi.sizing-projects.index'))
            ->assertOk()
            ->assertSee('tab-panel-enter', false);
    }
}
