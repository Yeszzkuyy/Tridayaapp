<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Instalasi;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Survey;
use App\Models\TechnicianSchedule;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TechnicianDashboardLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function technicianUser(string $locale, string $name = 'Teknisi Uji'): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole('technician');
        $user->preferences = ['locale' => $locale];
        $user->save();

        return $user;
    }

    private function seedDashboardData(User $technician): void
    {
        $customer = Customer::create(['name' => 'PT Teknisi Dashboard']);
        $workType = WorkType::create(['name' => 'Instalasi']);

        foreach (['Open', 'On Progress', 'Done', 'Pending'] as $i => $statusName) {
            $status = ProjectStatus::firstOrCreate(
                ['name' => $statusName],
                ['color' => 'blue', 'sort_order' => $i + 1]
            );

            Project::create([
                'customer_id' => $customer->id,
                'work_type_id' => $workType->id,
                'project_status_id' => $status->id,
                'pic_engineer' => $technician->name,
                'project_name' => 'Project '.$statusName,
            ]);
        }

        $project = Project::whereHas('status', fn ($q) => $q->where('name', 'On Progress'))->firstOrFail();

        Survey::create([
            'title' => 'Survey Lokasi',
            'project_id' => $project->id,
            'customer_id' => $customer->id,
            'sales_user_id' => $technician->id,
            'technician_user_id' => $technician->id,
            'survey_date' => '2026-12-16',
            'status' => 'on_survey',
        ]);

        Instalasi::create([
            'project_id' => $project->id,
            'customer_id' => $customer->id,
            'sales_user_id' => $technician->id,
            'technician_user_id' => $technician->id,
            'schedule_date' => '2026-12-17',
            'status' => 'on_progress',
        ]);

        $schedule = TechnicianSchedule::create([
            'user_id' => $technician->id,
            'title' => 'Jadwal Instalasi',
            'start_at' => '2026-12-18 09:00:00',
            'end_at' => '2026-12-18 11:00:00',
            'status' => 'scheduled',
        ]);
        $schedule->technicians()->attach($technician->id);
    }

    public function test_technician_dashboard_renders_indonesian_statuses_dates_and_labels(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

        $technician = $this->technicianUser('id');
        $this->seedDashboardData($technician);

        $response = $this->actingAs($technician)->get(route('teknisi.dashboard'));

        $response->assertOk()
            ->assertSee('Progres Pekerjaan')
            ->assertSee('4 Project')
            ->assertSee('Terbuka')
            ->assertSee('Dalam Pengerjaan')
            ->assertSee('Selesai')
            ->assertSee('Menunggu')
            ->assertSee('Tanpa Tugas')
            ->assertSee('Sedang Survey')
            ->assertSee('Terjadwal')
            ->assertSee('>DES<', false)
            ->assertSee('Request, survey, instalasi, dan jadwal yang ditugaskan kepada Anda.')
            ->assertDontSee('>Open<', false)
            ->assertDontSee('>On Progress<', false)
            ->assertDontSee('>Idle<', false)
            ->assertDontSee('>DEC<', false)
            ->assertDontSee('kepadamu');
    }

    public function test_technician_dashboard_english_locale_keeps_english_labels(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

        $technician = $this->technicianUser('en');
        $this->seedDashboardData($technician);

        $this->actingAs($technician)
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->assertSee('Work Progress')
            ->assertSee('4 Projects')
            ->assertSee('Open')
            ->assertSee('On Progress')
            ->assertSee('Done')
            ->assertSee('Idle')
            ->assertSee('Scheduled')
            ->assertSee('>DEC<', false);
    }
}
