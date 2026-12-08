<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileFieldCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_edit_profile_no_longer_shows_phone_and_signature_fields(): void
    {
        $user = User::factory()->create([
            'phone' => '081234567890',
            'signature_path' => 'signatures/old.png',
        ]);
        $user->assignRole('sales');

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Phone Number')
            ->assertDontSee('Digital Signature')
            ->assertDontSee('Used automatically in the signature block of the official quotation PDF.');
    }

    public function test_profile_update_does_not_require_phone_or_signature(): void
    {
        $user = User::factory()->create([
            'phone' => '081234567890',
            'signature_path' => 'signatures/old.png',
        ]);
        $user->assignRole('sales');

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => $user->email,
            ])
            ->assertRedirect(route('settings.advanced'));

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('081234567890', $user->phone);
        $this->assertSame('signatures/old.png', $user->signature_path);
    }
}
