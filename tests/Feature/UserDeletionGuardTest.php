<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDeletionGuardTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        return $user;
    }

    public function test_company_account_cannot_be_deleted_from_admin_panel(): void
    {
        $admin = $this->superAdmin();
        $karyawan = User::factory()->create(['email' => 'coba@tridayaapp.com']);
        $karyawan->assignRole('technician');

        $this->actingAs($admin)
            ->delete(route('admin-panel.users.destroy', $karyawan))
            ->assertRedirect()
            ->assertSessionHas('error', __('Employee accounts cannot be deleted here because they are linked to work records. If the employee is no longer active, remove their roles in Edit User to stop their access.'));

        $this->assertStringNotContainsString('CompanyUserSeeder', (string) session('error'));
        $this->assertNotSoftDeleted($karyawan);
    }

    public function test_regular_user_can_still_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $user = User::factory()->create();
        $user->assignRole('marketing');

        $this->actingAs($admin)
            ->delete(route('admin-panel.users.destroy', $user))
            ->assertRedirect();

        $this->assertSoftDeleted($user);
    }

    public function test_non_last_super_admin_can_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $other = User::factory()->create();
        $other->assignRole('super-admin');

        $this->actingAs($admin)
            ->delete(route('admin-panel.users.destroy', $other))
            ->assertRedirect();

        $this->assertSoftDeleted($other);
    }

    public function test_last_super_admin_cannot_self_delete_via_profile(): void
    {
        $admin = $this->superAdmin();
        // Jadikan dia satu-satunya super-admin
        User::where('email', 'superadmin@dbteknisi.com')->first()?->removeRole('super-admin');

        $this->actingAs($admin)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect()
            ->assertSessionHasErrors(['password' => __('This is the only Super Admin. Promote another Super Admin before deleting this account.')], null, 'userDeletion');

        $this->assertNotSoftDeleted($admin);
    }
}
