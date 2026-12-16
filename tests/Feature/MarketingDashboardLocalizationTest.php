<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MarketingDashboardLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function marketingUser(string $locale): User
    {
        $user = User::factory()->create();
        $user->assignRole('marketing');
        $user->preferences = ['locale' => $locale];
        $user->save();

        return $user;
    }

    public function test_marketing_dashboard_renders_indonesian_labels_sources_and_dates(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

        $marketing = $this->marketingUser('id');
        $customer = Customer::create(['name' => 'PT Marketing Dashboard']);

        $sources = ['whatsapp', 'telpon', 'canvasing', 'social_media', 'other'];

        foreach (['cool', 'warm', 'hot', 'won', 'lost'] as $i => $status) {
            Lead::create([
                'customer_id' => $customer->id,
                'pt_group' => 'NTI',
                'status' => $status,
                'source' => $sources[$i],
                'incoming_date' => today()->toDateString(),
                'kebutuhan' => 'Kebutuhan '.$status,
            ]);
        }

        $response = $this->actingAs($marketing)->get(route('marketing.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Marketing')
            ->assertSee('>New</span>', false)
            ->assertSee('>Warm</span>', false)
            ->assertSee('>Hot</span>', false)
            ->assertSee('>Won</span>', false)
            ->assertSee('>Lost</span>', false)
            ->assertSee('WhatsApp')
            ->assertSee('Telepon')
            ->assertSee('Canvassing')
            ->assertSee('Social Media')
            ->assertSee('Lainnya')
            ->assertSee('Won ÷ (Won + Lost)')
            ->assertSee('15 Des 2026')
            ->assertDontSee('15 Dec 2026')
            ->assertDontSee('x-text="selectedStatus"', false)
            ->assertSee('statusLabel(selectedStatus)');
    }

    public function test_marketing_dashboard_selected_status_uses_human_label(): void
    {
        $marketing = $this->marketingUser('id');

        $html = $this->actingAs($marketing)->get(route('marketing.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('statusLabel(selectedStatus)', $html);
        $this->assertStringNotContainsString('x-text="selectedStatus"', $html);
    }

    public function test_marketing_dashboard_english_locale_keeps_english_labels(): void
    {
        $marketing = $this->marketingUser('en');

        $this->actingAs($marketing)
            ->get(route('marketing.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Marketing')
            ->assertSee('Incoming Leads')
            ->assertSee('Leads by Source')
            ->assertSee('Won ÷ (Won + Lost)');
    }
}
