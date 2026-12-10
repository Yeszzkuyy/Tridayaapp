<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserNameValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_profile_accepts_a_longer_real_full_name(): void
    {
        $user = User::factory()->create();
        $user->assignRole('sales');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Muhammad Rizky Pratama Putra',
                'email' => $user->email,
            ])
            ->assertRedirect(route('settings.advanced'));

        $this->assertSame('Muhammad Rizky Pratama Putra', $user->fresh()->name);
    }

    public function test_profile_rejects_login_handles_with_numbers(): void
    {
        $user = User::factory()->create();
        $user->assignRole('sales');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'engineer3dy 05',
                'email' => $user->email,
            ])
            ->assertSessionHasErrors('name');

        $this->assertNotSame('engineer3dy 05', $user->fresh()->name);
    }

    public function test_admin_cannot_create_user_with_login_handle_as_name(): void
    {
        $admin = $this->makeUserWithRole([], 'super-admin');

        $this->actingAs($admin)
            ->post(route('admin-panel.users.store'), [
                'name' => 'engineer3dy 05',
                'email' => 'engineer3dy.06@gmail.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'roles' => ['technician'],
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('users', ['email' => 'engineer3dy.06@gmail.com']);
    }
}
