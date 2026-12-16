<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\SalesTarget;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SalesDashboardLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function salesUser(string $locale): User
    {
        $user = User::factory()->create();
        $user->assignRole('sales');
        $user->preferences = ['locale' => $locale];
        $user->save();

        return $user;
    }

    public function test_sales_dashboard_renders_indonesian_labels_statuses_and_dates(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

        $sales = $this->salesUser('id');

        SalesTarget::create([
            'user_id' => $sales->id,
            'period_month' => now()->month,
            'period_year' => now()->year,
            'target_revenue' => 100000000,
            'target_deals' => 5,
            'target_margin' => 5000000,
        ]);

        $customer = Customer::create(['name' => 'PT Sales Dashboard']);

        foreach (['cool', 'warm', 'hot', 'won', 'lost'] as $status) {
            Lead::create([
                'customer_id' => $customer->id,
                'pt_group' => 'NTI',
                'status' => $status,
                'kebutuhan' => 'Kebutuhan '.$status,
                'assigned_to' => $sales->id,
            ]);
        }

        $lead = Lead::where('assigned_to', $sales->id)->firstOrFail();

        FollowUp::create([
            'customer_id' => $customer->id,
            'lead_id' => $lead->id,
            'description' => 'Tindak lanjut Sales',
            'type' => 'call',
            'follow_up_date' => today()->toDateString(),
            'created_by' => $sales->id,
        ]);

        $response = $this->actingAs($sales)->get(route('sales.dashboard'));

        $response->assertOk()
            ->assertSee('KPI Pribadi Saya')
            ->assertSee('Lead Terlambat')
            ->assertSee('Buka laporan')
            ->assertSee('Laporan lengkap')
            ->assertSee('>New</span>', false)
            ->assertSee('>Warm</span>', false)
            ->assertSee('>Hot</span>', false)
            ->assertSee('>Won</span>', false)
            ->assertSee('>Lost</span>', false)
            ->assertSee('15 Des 2026')
            ->assertDontSee('15 Dec 2026')
            ->assertDontSee('KPI Personal Saya')
            ->assertDontSee('Lead Overdue')
            ->assertDontSee('Open tracker')
            ->assertDontSee('Report lengkap')
            ->assertDontSee('Cool')
            ->assertDontSee('Hangat')
            ->assertDontSee('Kalah');
    }

    public function test_sales_dashboard_english_locale_keeps_english_labels(): void
    {
        $sales = $this->salesUser('en');

        $this->actingAs($sales)
            ->get(route('sales.dashboard'))
            ->assertOk()
            ->assertSee('My Personal KPI')
            ->assertSee('Overdue Leads')
            ->assertSee('Open tracker');
    }

    public function test_sales_dashboard_copy_is_consistent_in_indonesian(): void
    {
        app()->setLocale('id');

        $this->assertSame('Lead Saya', __('My Leads'));
        $this->assertSame('Lead Terlambat', __('Overdue Leads'));
        $this->assertSame('Belum ditugaskan', __('Not assigned yet'));
        $this->assertSame('Task Inside Sales Aktif', __('Active Inside Sales Tasks'));
        $this->assertSame('Laporan lengkap', __('Report complete'));
        $this->assertSame('Sebagian sudah dilaporkan', __('Partially reported'));
        $this->assertSame('Belum dilaporkan', __('Not reported'));
        $this->assertSame('Laporan Terkirim', __('Report Sent'));
        $this->assertSame('Kirim laporan', __('Send report'));
        $this->assertSame('Buka laporan', __('Open tracker'));
        $this->assertSame('Laporan terakhir dikirim pukul 09:00.', __('Last report sent at :time.', ['time' => '09:00']));
        $this->assertSame('Tercapai', __('Achieved'));
        $this->assertSame('Belum Ada Closing', __('Kejar Target'));
        $this->assertSame('Target closing tercapai!', __('Closing target achieved!'));
        $this->assertSame('Lead aktif siap closing', __('active leads ready to close'));
        $this->assertSame('Closing', __('Closing'));
        $this->assertSame('tersisa', __('remaining'));
        $this->assertSame('Belum ada Lead yang ditugaskan kepada Anda.', __('No leads assigned to you yet.'));
    }
}
