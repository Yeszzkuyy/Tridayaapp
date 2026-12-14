<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\Survey;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integrasi Project ↔ Work:
 * - filter Project / Non-Project di papan Work,
 * - tab Work di detail project,
 * - bidang teknis project yang menjadi nilai awal form Work.
 */
class ProjectWorkIntegrationTest extends TestCase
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

    private function project(string $name, ?WorkType $technicalField = null): Project
    {
        $customer = Customer::firstOrCreate(['name' => $name.' Customer']);
        $stage = WorkType::create([
            'name' => 'Instalasi '.$name,
            'category' => WorkType::CATEGORY_STAGE,
        ]);

        return Project::withoutEvents(fn () => Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $stage->id,
            'technical_field_id' => $technicalField?->id,
            'project_name' => $name,
        ]));
    }

    public function test_work_board_filters_project_and_non_project_rows(): void
    {
        $technician = $this->userWithRole('technician');
        $project = $this->project('Project Alpha');

        Survey::create([
            'title' => 'Survey Project Alpha',
            'status' => 'scheduled',
            'project_id' => $project->id,
        ]);
        Survey::create([
            'title' => 'Survey Lepas',
            'status' => 'scheduled',
        ]);

        $linked = $this->actingAs($technician)
            ->get(route('teknisi.work.index', ['project_scope' => 'project']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Survey Project Alpha', $linked);
        $this->assertStringNotContainsString('Survey Lepas', $linked);

        $standalone = $this->actingAs($technician)
            ->get(route('teknisi.work.index', ['project_scope' => 'non_project']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Survey Lepas', $standalone);
        $this->assertStringNotContainsString('Survey Project Alpha', $standalone);
    }

    public function test_project_detail_has_work_tab_with_only_its_works(): void
    {
        $technician = $this->userWithRole('technician');
        $alpha = $this->project('Project Alpha');
        $beta = $this->project('Project Beta');

        Survey::create([
            'title' => 'Survey Alpha Saja',
            'status' => 'scheduled',
            'project_id' => $alpha->id,
        ]);
        Survey::create([
            'title' => 'Survey Beta Saja',
            'status' => 'scheduled',
            'project_id' => $beta->id,
        ]);

        $this->actingAs($technician)
            ->get(route('projects.show', $alpha))
            ->assertOk()
            ->assertSee('Work')
            ->assertSee('Technical Field')
            ->assertSee('Survey Alpha Saja')
            ->assertDontSee('Survey Beta Saja');
    }

    public function test_project_technical_field_preselects_work_forms_and_is_used_as_default(): void
    {
        $technician = $this->userWithRole('technician');
        $sales = $this->userWithRole('sales');
        $field = WorkType::create([
            'name' => 'Video Conference',
            'category' => WorkType::CATEGORY_FIELD,
        ]);
        $project = $this->project('Project Vicon', $field);

        $expected = 'value="'.$field->id.'"';

        $this->actingAs($technician)
            ->get(route('teknisi.surveys.create', ['project_id' => $project->id]))
            ->assertOk()
            ->assertSee($expected, false);

        $this->actingAs($technician)
            ->get(route('teknisi.instalasis.create', ['project_id' => $project->id]))
            ->assertOk()
            ->assertSee($expected, false);

        $this->actingAs($sales)
            ->get(route('sales.price-requests.create', ['project_id' => $project->id]))
            ->assertOk()
            ->assertSee($expected, false);

        // Store tanpa work_type_id: memakai bidang teknis project.
        $this->actingAs($technician)->post(route('teknisi.surveys.store'), [
            'title' => 'Survey Ikut Project',
            'sales_user_id' => $sales->id,
            'project_id' => $project->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('surveys', [
            'title' => 'Survey Ikut Project',
            'work_type_id' => $field->id,
        ]);
    }

    public function test_project_create_and_edit_store_technical_field(): void
    {
        $admin = $this->userWithRole('super-admin');
        $customer = Customer::create(['name' => 'PT Bidang Project']);
        $stage = WorkType::create([
            'name' => 'Instalasi Project',
            'category' => WorkType::CATEGORY_STAGE,
        ]);
        $field = WorkType::create([
            'name' => 'CCTV & Security',
            'category' => WorkType::CATEGORY_FIELD,
        ]);

        $lead = \App\Models\Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'status' => 'warm',
        ]);

        $this->actingAs($admin)->post(route('projects.store'), [
            'lead_id' => $lead->id,
            'project_name' => 'Project CCTV',
            'work_type_id' => $stage->id,
            'technical_field_id' => $field->id,
        ])->assertRedirect();

        $project = Project::where('project_name', 'Project CCTV')->firstOrFail();
        $this->assertSame($field->id, $project->technical_field_id);

        // Edit boleh mengosongkan bidang teknis.
        $this->actingAs($admin)->put(route('projects.update', $project), [
            'project_name' => 'Project CCTV',
            'work_type_id' => $stage->id,
            'technical_field_id' => '',
        ])->assertRedirect();

        $this->assertNull($project->refresh()->technical_field_id);
    }
}
