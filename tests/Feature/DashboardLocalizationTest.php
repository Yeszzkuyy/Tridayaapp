<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectStatus;
use App\Models\ProjectTask;
use App\Models\TechnicalRequest;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithLocale(string $role, string $locale): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        $user->preferences = ['locale' => $locale];
        $user->save();

        return $user;
    }

    public function test_main_dashboard_renders_indonesian_statuses_and_dates(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

        $technician = $this->userWithLocale('technician', 'id');

        $customer = Customer::create([
            'name' => 'PT Dashboard Test',
            'status' => 'deal',
        ]);

        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'status' => 'warm',
            'kebutuhan' => 'Perbaikan Jaringan',
            'assigned_to' => $technician->id,
        ]);

        $workType = WorkType::create(['name' => 'Instalasi']);

        $hold = ProjectStatus::create(['name' => 'Hold', 'color' => 'red', 'sort_order' => 1]);
        $maintenance = ProjectStatus::create(['name' => 'Maintenance', 'color' => 'purple', 'sort_order' => 2]);

        $holdProject = Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'project_status_id' => $hold->id,
            'pic_engineer' => $technician->name,
            'project_name' => 'Project Hold',
        ]);

        ProjectActivity::create([
            'project_id' => $holdProject->id,
            'user_id' => $technician->id,
            'activity_date' => now()->subWeek(),
            'title' => 'Updated project status',
            'description' => 'Status project diperbarui',
        ]);

        Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'project_status_id' => $maintenance->id,
            'pic_engineer' => $technician->name,
            'project_name' => 'Project Maintenance',
        ]);

        TechnicalRequest::create([
            'lead_id' => $lead->id,
            'requested_by' => $technician->id,
            'request_type' => 'troubleshooting',
            'title' => 'Perbaikan Jaringan',
            'priority' => 'normal',
            'status' => 'on_progress',
            'assigned_technician_id' => $technician->id,
        ]);

        $response = $this->actingAs($technician)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Rincian Status Project')
            ->assertSee('Agenda & Task Saya Hari Ini')
            ->assertSee('Dalam Pengerjaan')
            ->assertSee('Ditahan')
            ->assertSee('Pemeliharaan')
            ->assertSee('>DES</span>', false)
            ->assertSee('15 Des 2026')
            ->assertSee('1 minggu yang lalu')
            ->assertDontSee('1mgg yang lalu')
            ->assertDontSee('15 Dec 2026')
            ->assertDontSee('On Progress');
    }

    public function test_main_dashboard_keeps_english_labels_in_english_locale(): void
    {
        $technician = $this->userWithLocale('technician', 'en');

        $this->actingAs($technician)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Project Status Breakdown')
            ->assertSee('My Agenda & Tasks Today');
    }

    public function test_main_dashboard_is_indonesian_for_each_role(): void
    {
        foreach (['marketing', 'sales', 'technician', 'ceo', 'management', 'super-admin'] as $role) {
            $user = $this->userWithLocale($role, 'id');

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Rincian Status Project')
                ->assertSee('Agenda & Task Saya Hari Ini')
                ->assertDontSee('Project Status Breakdown')
                ->assertDontSee('My Agenda & Tasks Today');
        }
    }

    public function test_dashboard_lead_and_task_status_labels_follow_the_glossary(): void
    {
        app()->setLocale('id');

        $this->assertSame('New', Lead::salesStatusLabel('cool'));
        $this->assertSame('Warm', Lead::salesStatusLabel('warm'));
        $this->assertSame('Hot', Lead::salesStatusLabel('hot'));
        $this->assertSame('Won', Lead::salesStatusLabel('won'));
        $this->assertSame('Lost', Lead::salesStatusLabel('lost'));

        $this->assertSame('Belum Dikerjakan', LeadTask::statusLabel('todo'));
        $this->assertSame('Menunggu Inside Sales', LeadTask::statusLabel('waiting_inside_sales'));
        $this->assertSame('Dalam Proses', LeadTask::statusLabel('in_progress'));
        $this->assertSame('Quotation siap', LeadTask::statusLabel('quotation_ready'));
        $this->assertSame('Cek Sales', LeadTask::statusLabel('review'));
        $this->assertSame('Selesai', LeadTask::statusLabel('done'));
        $this->assertSame('Dibatalkan', LeadTask::statusLabel('cancelled'));

        $this->assertSame('Dalam Pengerjaan', TechnicalRequest::statusLabel('on_progress'));
        $this->assertSame('Terbuka', ProjectTask::statusLabel('Open'));
        $this->assertSame('Dalam Proses', ProjectTask::statusLabel('Progress'));
        $this->assertSame('Selesai', ProjectTask::statusLabel('Done'));

        foreach ([
            'Your scheduled activities and active tasks for today.',
            'Your technical schedules, field work, and active engineering tasks.',
            'Your scheduled meetings, customer follow-ups, and active deals.',
            'Your assigned quotation and inside sales tasks.',
            'Active schedules, ongoing projects, and operational priorities today.',
        ] as $key) {
            $translated = __($key);
            $this->assertStringNotContainsString('kamu', strtolower($translated), $key);
            $this->assertStringNotContainsString('kepadamu', strtolower($translated), $key);
            $this->assertStringNotContainsString('aktifmu', strtolower($translated), $key);
        }

        foreach ([
            'Your scheduled activities and active tasks for today.',
            'Your technical schedules, field work, and active engineering tasks.',
            'Your assigned quotation and inside sales tasks.',
        ] as $key) {
            $this->assertStringContainsString('Anda', __($key), $key);
        }
    }

    public function test_all_five_dashboards_render_in_indonesian_and_english(): void
    {
        $dashboards = [
            ['role' => 'sales', 'route' => 'sales.dashboard', 'id' => 'KPI Pribadi Saya', 'en' => 'My Personal KPI'],
            ['role' => 'marketing', 'route' => 'marketing.dashboard', 'id' => 'Lead per Sumber', 'en' => 'Leads by Source'],
            ['role' => 'technician', 'route' => 'teknisi.dashboard', 'id' => 'Progres Pekerjaan', 'en' => 'Work Progress'],
            ['role' => 'inside-sales', 'route' => 'inside-sales.dashboard', 'id' => 'Antrean Request', 'en' => 'Request Queue'],
            ['role' => 'sales', 'route' => 'dashboard', 'id' => 'Rincian Status Project', 'en' => 'Project Status Breakdown'],
        ];

        foreach (['id', 'en'] as $locale) {
            foreach ($dashboards as $dashboard) {
                $user = $this->userWithLocale($dashboard['role'], $locale);

                $this->actingAs($user)
                    ->get(route($dashboard['route']))
                    ->assertOk()
                    ->assertSee($dashboard[$locale]);
            }
        }
    }
}
