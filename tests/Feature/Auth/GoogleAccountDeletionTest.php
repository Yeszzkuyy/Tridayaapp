<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_google_user_can_delete_account_by_confirming_email(): void
    {
        $user = User::factory()->create([
            'email' => 'karyawan@gmail.com',
            'google_id' => 'google-id-123',
        ]);
        $user->assignRole('technician');

        $response = $this->actingAs($user)->delete(route('profile.destroy'), [
            'confirm_email' => 'karyawan@gmail.com',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted($user->fresh());
    }

    public function test_google_user_cannot_delete_account_with_wrong_email(): void
    {
        $user = User::factory()->create([
            'email' => 'karyawan@gmail.com',
            'google_id' => 'google-id-123',
        ]);
        $user->assignRole('technician');

        $response = $this->actingAs($user)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), [
                'confirm_email' => 'oranglain@gmail.com',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'confirm_email')
            ->assertRedirect(route('profile.edit'));

        $this->assertNotSoftDeleted($user);
    }

    public function test_google_user_cannot_delete_account_without_email_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'karyawan@gmail.com',
            'google_id' => 'google-id-123',
        ]);
        $user->assignRole('technician');

        $this->actingAs($user)
            ->delete(route('profile.destroy'), [])
            ->assertSessionHasErrorsIn('userDeletion', 'confirm_email');

        $this->assertNotSoftDeleted($user);
    }

    public function test_email_confirmation_cannot_delete_non_google_account(): void
    {
        $user = User::factory()->create([
            'email' => 'karyawan@gmail.com',
            'google_id' => null,
        ]);
        $user->assignRole('technician');

        $this->actingAs($user)
            ->delete(route('profile.destroy'), [
                'confirm_email' => 'karyawan@gmail.com',
            ])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotSoftDeleted($user);
    }

    public function test_google_user_with_company_email_is_blocked_from_self_deletion(): void
    {
        $user = User::factory()->create([
            'email' => 'karyawan@tridayaapp.com',
            'google_id' => 'google-id-123',
        ]);
        $user->assignRole('technician');

        $response = $this->actingAs($user)->delete(route('profile.destroy'), [
            'confirm_email' => 'karyawan@tridayaapp.com',
        ]);

        $response->assertSessionHasErrorsIn('userDeletion', 'confirm_email');

        $this->assertNotSoftDeleted($user);
    }

    public function test_google_user_profile_shows_delete_account_form(): void
    {
        $user = User::factory()->create([
            'email' => 'karyawan@gmail.com',
            'google_id' => 'google-id-123',
        ]);
        $user->assignRole('technician');

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('confirm-google-user-deletion', false)
            ->assertSee('confirm_email', false);
    }

    public function test_non_google_profile_does_not_show_google_delete_form(): void
    {
        $user = User::factory()->create(['google_id' => null]);
        $user->assignRole('technician');

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('confirm-google-user-deletion', false);
    }
}
