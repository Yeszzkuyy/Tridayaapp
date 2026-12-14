<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * My Leads tidak lagi menampilkan panduan (kartu 3 langkah, tombol "?", dan
 * sorotan driver.js). Filter dan aksi utama tetap ada.
 */
class MyLeadsGuideRemovedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_my_leads_hides_onboarding_guide_and_tour(): void
    {
        $sales = User::factory()->create();
        $sales->assignRole('sales');

        $customer = Customer::create(['name' => 'PT Panduan '.uniqid()]);
        Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'cool',
            'assigned_to' => $sales->id,
            'incoming_date' => now()->toDateString(),
        ]);

        $this->actingAs($sales)
            ->get(route('sales.my-leads'))
            ->assertOk()
            ->assertDontSeeText(__('Quick guide: 3 steps to follow up'))
            ->assertDontSeeText(__('Show guide'))
            ->assertDontSee('leads-tour', false)
            ->assertDontSee('data-tour="followup"', false)
            ->assertSeeText('My Leads')
            ->assertSee(route('sales.my-leads.export'), false);
    }
}
