<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Survey;
use App\Models\TechnicalRequest;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Papan Pekerjaan engineer bisa dipisah per bidang teknis memakai master
 * Work Type yang sama dengan Project.
 */
class EngineerWorkTypeFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function surveyWithWorkType(string $title, ?int $workTypeId = null): Survey
    {
        return Survey::create([
            'title' => $title,
            'status' => 'scheduled',
            'work_type_id' => $workTypeId,
        ]);
    }

    public function test_work_board_filters_rows_by_work_type(): void
    {
        $technician = $this->userWithRole('technician');
        $vicon = WorkType::create(['name' => 'Video Conference']);
        $ups = WorkType::create(['name' => 'UPS & Power']);

        $this->surveyWithWorkType('Survey Vicon', $vicon->id);
        $this->surveyWithWorkType('Survey UPS', $ups->id);
        $this->surveyWithWorkType('Survey Tanpa Bidang');

        $viconHtml = $this->actingAs($technician)
            ->get(route('teknisi.work.index', ['work_type' => $vicon->id]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Survey Vicon', $viconHtml);
        $this->assertStringNotContainsString('Survey UPS', $viconHtml);
        $this->assertStringNotContainsString('Survey Tanpa Bidang', $viconHtml);

        $noneHtml = $this->actingAs($technician)
            ->get(route('teknisi.work.index', ['work_type' => 'none']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Survey Tanpa Bidang', $noneHtml);
        $this->assertStringNotContainsString('Survey Vicon', $noneHtml);
    }

    public function test_work_board_shows_work_type_label_on_row(): void
    {
        $technician = $this->userWithRole('technician');
        $vicon = WorkType::create(['name' => 'Video Conference']);
        $this->surveyWithWorkType('Survey Vicon', $vicon->id);

        $this->actingAs($technician)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->assertSee('Survey Vicon')
            ->assertSee('Video Conference')
            ->assertSee(__('All technical fields'));
    }

    public function test_survey_store_saves_work_type(): void
    {
        $technician = $this->userWithRole('technician');
        $sales = $this->userWithRole('sales');
        $workType = WorkType::create(['name' => 'IP Phone / VoIP']);

        $this->actingAs($technician)
            ->post(route('teknisi.surveys.store'), [
                'title' => 'Survey IP Phone',
                'sales_user_id' => $sales->id,
                'technician_user_id' => $technician->id,
                'work_type_id' => $workType->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('surveys', [
            'title' => 'Survey IP Phone',
            'work_type_id' => $workType->id,
        ]);
    }

    public function test_inactive_work_type_is_rejected(): void
    {
        $technician = $this->userWithRole('technician');
        $sales = $this->userWithRole('sales');
        $inactive = WorkType::create(['name' => 'Bidang Lama', 'is_active' => false]);

        $this->actingAs($technician)
            ->post(route('teknisi.surveys.store'), [
                'title' => 'Survey Bidang Lama',
                'sales_user_id' => $sales->id,
                'work_type_id' => $inactive->id,
            ])
            ->assertSessionHasErrors('work_type_id');

        $this->assertDatabaseMissing('surveys', ['title' => 'Survey Bidang Lama']);
    }

    public function test_schedule_page_has_work_type_field(): void
    {
        $technician = $this->userWithRole('technician');
        WorkType::create(['name' => 'UPS & Power']);

        $this->actingAs($technician)
            ->get(route('teknisi.jadwal'))
            ->assertOk()
            ->assertSee(__('Technical Field'))
            ->assertSee('UPS &amp; Power', false);
    }

    public function test_installation_and_price_request_store_save_work_type(): void
    {
        $technician = $this->userWithRole('technician');
        $sales = $this->userWithRole('sales');
        $customer = Customer::create(['name' => 'PT Bidang Instalasi']);
        $workType = WorkType::create(['name' => 'CCTV & Security']);
        $project = Project::withoutEvents(fn () => Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'project_name' => 'Project CCTV',
        ]));

        $this->actingAs($technician)
            ->post(route('teknisi.instalasis.store'), [
                'project_id' => $project->id,
                'work_type_id' => $workType->id,
                'status' => 'scheduled',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('instalasis', [
            'project_id' => $project->id,
            'work_type_id' => $workType->id,
        ]);

        $this->actingAs($sales)
            ->post(route('sales.price-requests.store'), [
                'customer_id' => $customer->id,
                'work_type_id' => $workType->id,
                'notes' => 'Butuh harga 4 kamera CCTV.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('price_requests', [
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
        ]);
    }

    public function test_schedule_store_saves_work_type(): void
    {
        $technician = $this->userWithRole('technician');
        $workType = WorkType::create(['name' => 'Networking / Firewall']);

        $this->actingAs($technician)
            ->post(route('teknisi.schedules.store'), [
                'title' => 'Survey Networking',
                'technician_user_id' => $technician->id,
                'work_type_id' => $workType->id,
                'date' => '2026-12-10',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'status' => 'scheduled',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('technician_schedules', [
            'title' => 'Survey Networking',
            'work_type_id' => $workType->id,
        ]);
    }

    public function test_job_forms_render_work_type_selector(): void
    {
        $technician = $this->userWithRole('technician');
        $sales = $this->userWithRole('sales');
        WorkType::create(['name' => 'Video Conference']);

        $this->actingAs($sales)->get(route('sales.technical-requests.create'))
            ->assertOk()->assertSee(__('Technical Field'));

        $this->actingAs($sales)->get(route('sales.price-requests.create'))
            ->assertOk()->assertSee(__('Technical Field'));

        $this->actingAs($technician)->get(route('teknisi.surveys.create'))
            ->assertOk()->assertSee(__('Technical Field'));

        $this->actingAs($technician)->get(route('teknisi.instalasis.create'))
            ->assertOk()->assertSee(__('Technical Field'));
    }

    public function test_technical_request_store_saves_work_type(): void
    {
        $sales = $this->userWithRole('sales');
        $customer = Customer::create(['name' => 'PT Bidang Teknis']);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'assigned_to' => $sales->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
        ]);
        $workType = WorkType::create(['name' => 'Networking / Firewall']);

        $this->actingAs($sales)
            ->post(route('sales.technical-requests.store'), [
                'lead_id' => $lead->id,
                'request_type' => 'survey',
                'title' => 'Request Networking',
                'location' => 'Jakarta',
                'work_type_id' => $workType->id,
            ])
            ->assertRedirect();

        $request = TechnicalRequest::where('title', 'Request Networking')->firstOrFail();
        $this->assertSame($workType->id, $request->work_type_id);
    }
}
