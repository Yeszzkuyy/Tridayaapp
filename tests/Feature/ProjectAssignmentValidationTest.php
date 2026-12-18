<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAssignmentValidationTest extends TestCase
{
    use RefreshDatabase;

    private function makeProject(string $name): Project
    {
        return Project::withoutEvents(fn () => Project::create([
            'project_name' => $name,
            'customer_id' => Customer::create(['name' => $name])->id,
            'work_type_id' => WorkType::create(['name' => 'Instalasi'])->id,
        ]));
    }

    public function test_support_requires_an_active_engineer_and_records_only_valid_assignments(): void
    {
        $lead = $this->makeUserWithRole([], 'lead-technician');
        $engineer = $this->makeUserWithRole([], 'technician');
        $sales = $this->makeUserWithRole([], 'sales');
        $archivedEngineer = $this->makeUserWithRole([], 'technician');
        $archivedEngineer->delete();
        $project = $this->makeProject('Project Support');
        $form = route('project-supports.create', $project);
        $store = route('project-supports.store', $project);

        $this->actingAs($lead)->get($form)->assertOk()->assertSee($engineer->name)->assertDontSee($sales->name);
        foreach ([$sales->id, $archivedEngineer->id, User::max('id') + 1] as $invalidId) {
            $this->from($form)->post($store, ['user_id' => $invalidId])
                ->assertRedirect($form)
                ->assertSessionHasErrors('user_id');
        }
        $this->assertDatabaseCount('project_supports', 0);
        $this->assertDatabaseCount('project_activities', 0);

        $this->post($store, ['user_id' => $engineer->id])->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseHas('project_supports', ['project_id' => $project->id, 'user_id' => $engineer->id]);
        $this->assertDatabaseHas('project_activities', ['project_id' => $project->id, 'user_id' => $lead->id]);
    }

    public function test_task_checks_engineer_status_and_dates_before_saving(): void
    {
        $lead = $this->makeUserWithRole([], 'lead-technician');
        $engineer = $this->makeUserWithRole([], 'technician');
        $sales = $this->makeUserWithRole([], 'sales');
        $project = $this->makeProject('Project Tasks');
        $form = route('project-tasks.create', $project);
        $store = route('project-tasks.store', $project);
        $payload = [
            'title' => 'Cek lokasi',
            'assigned_to' => $engineer->id,
            'status' => 'Progress',
            'start_date' => '2026-12-21',
            'due_date' => '2026-12-22',
        ];

        $this->actingAs($sales)->post($store, $payload)->assertForbidden();
        $this->actingAs($lead)->get($form)->assertOk()->assertSee($engineer->name);
        $this->from($form)->post($store, array_replace($payload, [
            'assigned_to' => $sales->id,
            'status' => 'Unknown',
            'due_date' => '2026-12-20',
        ]))->assertRedirect($form)->assertSessionHasErrors(['assigned_to', 'status', 'due_date']);
        $this->from($form)->post($store, array_replace($payload, ['start_date' => '2026-02-30']))
            ->assertRedirect($form)->assertSessionHasErrors('start_date');
        $this->assertDatabaseCount('project_tasks', 0);

        $this->post($store, $payload)->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseHas('project_tasks', ['project_id' => $project->id, 'title' => $payload['title'], 'status' => 'Progress']);
        $task = $project->tasks()->sole();
        $this->assertEquals($engineer->id, $task->assigned_to);
        $this->assertSame($payload['start_date'], $task->start_date->toDateString());
        $this->assertSame($payload['due_date'], $task->due_date->toDateString());

        unset($payload['start_date'], $payload['assigned_to']);
        $this->post($store, array_replace($payload, ['status' => 'Pending']))
            ->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseHas('project_tasks', ['project_id' => $project->id, 'assigned_to' => null, 'start_date' => null, 'status' => 'Open']);
    }
}
