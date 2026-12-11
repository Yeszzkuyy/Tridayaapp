<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendingApprovalNameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_pending_screen_shows_the_full_name_form(): void
    {
        $user = User::factory()->create(['name' => 'Raafi S']);

        $this->actingAs($user)
            ->get(route('pending.approval'))
            ->assertOk()
            ->assertSee(__('Waiting for Super Admin Approval'))
            ->assertSee('pending-name-form', false)
            ->assertSee(route('pending.name.update'), false);
    }

    public function test_user_waiting_for_role_can_save_a_real_full_name(): void
    {
        $user = User::factory()->create(['name' => 'engineer3dy 05']);

        $this->actingAs($user)
            ->put(route('pending.name.update'), ['name' => 'Agil Nurohman'])
            ->assertRedirect(route('pending.approval'))
            ->assertSessionHas('status');

        $this->assertSame('Agil Nurohman', $user->fresh()->name);
    }

    public function test_pending_name_can_be_saved_via_json_without_redirect(): void
    {
        $user = User::factory()->create(['name' => 'engineer3dy 05']);

        $this->actingAs($user)
            ->putJson(route('pending.name.update'), ['name' => 'Agil Nurohman'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'name' => 'Agil Nurohman',
            ]);

        $this->assertSame('Agil Nurohman', $user->fresh()->name);
    }

    public function test_pending_name_json_returns_validation_errors(): void
    {
        $user = User::factory()->create(['name' => 'engineer3dy 05']);

        $this->actingAs($user)
            ->putJson(route('pending.name.update'), ['name' => 'engineer3dy 06'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->assertSame('engineer3dy 05', $user->fresh()->name);
    }

    public function test_pending_name_rejects_login_handles_with_numbers(): void
    {
        $user = User::factory()->create(['name' => 'engineer3dy 05']);

        $this->actingAs($user)
            ->put(route('pending.name.update'), ['name' => 'engineer3dy 06'])
            ->assertSessionHasErrors('name');

        $this->assertSame('engineer3dy 05', $user->fresh()->name);
    }

    public function test_user_with_role_cannot_change_name_through_pending_form(): void
    {
        $user = $this->makeUserWithRole([], 'technician');

        $this->actingAs($user)
            ->put(route('pending.name.update'), ['name' => 'Nama Lain'])
            ->assertRedirect(route('dashboard'));

        $this->assertNotSame('Nama Lain', $user->fresh()->name);
    }

    public function test_guest_cannot_save_pending_name(): void
    {
        $this->put(route('pending.name.update'), ['name' => 'Agil Nurohman'])
            ->assertRedirect(route('login'));
    }
}
