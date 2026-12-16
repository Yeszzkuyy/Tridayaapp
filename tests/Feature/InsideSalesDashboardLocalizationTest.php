<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InsideSalesTodo;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InsideSalesDashboardLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function insideUser(string $locale): User
    {
        $user = User::factory()->create();
        $user->assignRole('inside-sales');
        $user->preferences = ['locale' => $locale];
        $user->save();

        return $user;
    }

    private function salesUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('sales');

        return $user;
    }

    private function makeLead(User $sales): Lead
    {
        $customer = Customer::create([
            'name' => 'PT Inside Sales Dashboard',
            'pt_group' => 'NTI',
            'created_by' => $sales->id,
        ]);

        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
        ]);
    }

    private function makeTask(Lead $lead, User $sales, User $inside, string $status, ?string $dueDate = null): LeadTask
    {
        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Task '.$status,
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => $status,
            'priority' => 'high',
            'due_date' => $dueDate,
        ]);
    }

    private function seedDashboardData(string $locale): User
    {
        $inside = $this->insideUser($locale);
        $sales = $this->salesUser();
        $lead = $this->makeLead($sales);

        // Dua task saja agar tabel tetap ringkas: satu punya quotation, satu belum.
        $withProposal = $this->makeTask($lead, $sales, $inside, 'todo', '2026-12-20');
        $this->makeTask($lead, $sales, $inside, 'in_progress', '2026-12-21');

        Proposal::create([
            'lead_id' => $lead->id,
            'lead_task_id' => $withProposal->id,
            'is_latest' => true,
            'proposal_number' => '010/NTI-AS/2026',
            'company_code' => 'NTI',
            'revision_number' => 0,
            'created_by' => $sales->id,
            'proposal_date' => today(),
            'customer' => $lead->customer->name,
            'letterhead_pt' => 'NTI',
            'grand_total' => 15000000,
            'status' => 'ready',
        ]);

        InsideSalesTodo::create([
            'user_id' => $inside->id,
            'title' => 'Kirim quotation ke customer',
            'due_date' => '2026-12-10',
        ]);

        return $inside;
    }

    public function test_inside_sales_dashboard_renders_indonesian_labels_statuses_and_dates(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

        $inside = $this->seedDashboardData('id');

        $response = $this->actingAs($inside)->get(route('inside-sales.dashboard'));

        $response->assertOk()
            ->assertSee('Draft Quotation')
            ->assertSee('Won / PO')
            ->assertSee('1 belum selesai')
            ->assertSee('Belum Dikerjakan')
            ->assertSee('Dalam Proses')
            ->assertSee('20 Des 2026')
            ->assertSee('10 Des 2026')
            ->assertSee('Terlambat')
            ->assertSee('Kerjakan Task')
            ->assertSee('Buka Task')
            ->assertSee('Daftar Task')
            ->assertSee('Lihat semua request')
            ->assertDontSee('10 Dec 2026')
            ->assertDontSee('20 Dec 2026')
            ->assertDontSee('Quotation Draft')
            ->assertDontSee('Penawaran Harga')
            ->assertDontSee('Buat Penawaran')
            ->assertDontSee('3 terbuka')
            ->assertDontSee('kamu');
    }

    public function test_inside_sales_dashboard_english_locale_keeps_english_labels(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

        $inside = $this->seedDashboardData('en');

        $this->actingAs($inside)
            ->get(route('inside-sales.dashboard'))
            ->assertOk()
            ->assertSee('Request Queue')
            ->assertSee('Draft Quotation')
            ->assertSee('Won / PO')
            ->assertSee('1 open')
            ->assertSee('Work on Task')
            ->assertSee('Open Task')
            ->assertSee('Daily Reminders')
            ->assertSee('20 Dec 2026');
    }
}
