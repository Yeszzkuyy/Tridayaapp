<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\SizingProject;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SizingProjectAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeProject(): Project
    {
        $customer = Customer::create(['name' => 'PT Sizing Akses', 'pt_group' => 'NTI']);
        $workType = WorkType::firstOrCreate(['name' => 'Instalasi']);

        return Project::withoutEvents(fn () => Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'project_name' => 'Project Sizing Akses',
        ]));
    }

    public function test_other_technician_cannot_edit_update_or_delete_sizing_of_another_owner(): void
    {
        $owner = $this->user('technician');
        $other = $this->user('technician');
        $project = $this->makeProject();

        $sizing = SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $owner->id,
            'status' => 'draft',
            'sizing_type' => 'electric',
        ]);

        $this->actingAs($other)
            ->get(route('teknisi.sizing-projects.edit', $sizing))
            ->assertForbidden();

        $this->actingAs($other)
            ->put(route('teknisi.sizing-projects.update', $sizing), [
                'project_id' => $project->id,
                'status' => 'completed',
            ])
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('teknisi.sizing-projects.destroy', $sizing))
            ->assertForbidden();

        $this->assertDatabaseHas('sizing_projects', [
            'id' => $sizing->id,
            'status' => 'draft',
            'deleted_at' => null,
        ]);
    }

    public function test_read_only_roles_do_not_see_edit_or_delete_actions(): void
    {
        $owner = $this->user('technician');
        $project = $this->makeProject();

        $sizing = SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $owner->id,
            'status' => 'draft',
            'sizing_type' => 'electric',
        ]);

        foreach ([$this->user('prakerin-technician'), $this->user('ceo')] as $viewer) {
            $indexHtml = $this->actingAs($viewer)
                ->get(route('teknisi.sizing-projects.index'))
                ->assertOk()
                ->getContent();

            $this->assertStringNotContainsString(route('teknisi.sizing-projects.edit', $sizing), $indexHtml);
            $this->assertStringNotContainsString('name="_method" value="DELETE"', $indexHtml);

            $this->actingAs($viewer)
                ->get(route('teknisi.sizing-projects.show', $sizing))
                ->assertOk()
                ->assertDontSee(route('teknisi.sizing-projects.edit', $sizing), false);
        }
    }

    public function test_owner_lead_and_project_support_can_manage_sizing(): void
    {
        $owner = $this->user('technician');
        $lead = $this->user('lead-technician');
        $support = $this->user('technician');
        $project = $this->makeProject();
        $project->supportUsers()->attach($support->id);

        $sizing = SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $owner->id,
            'status' => 'draft',
            'sizing_type' => 'electric',
        ]);

        $this->actingAs($owner)->get(route('teknisi.sizing-projects.edit', $sizing))->assertOk();
        $this->actingAs($lead)->get(route('teknisi.sizing-projects.edit', $sizing))->assertOk();
        $this->actingAs($support)->get(route('teknisi.sizing-projects.edit', $sizing))->assertOk();

        $this->actingAs($owner)
            ->put(route('teknisi.sizing-projects.update', $sizing), [
                'project_id' => $project->id,
                'status' => 'in_progress',
            ])
            ->assertRedirect(route('teknisi.sizing-projects.show', $sizing));

        $this->assertSame('in_progress', $sizing->fresh()->status);

        $this->actingAs($owner)
            ->delete(route('teknisi.sizing-projects.destroy', $sizing))
            ->assertRedirect(route('teknisi.sizing-projects.index'));

        $this->assertSoftDeleted($sizing);
    }

    public function test_store_and_update_reject_non_engineer_technician(): void
    {
        $owner = $this->user('technician');
        $sales = $this->user('sales');
        $project = $this->makeProject();

        $this->actingAs($owner)->post(route('teknisi.sizing-projects.store'), [
            'project_id' => $project->id,
            'technician_user_id' => $sales->id,
            'status' => 'draft',
        ])->assertSessionHasErrors('technician_user_id');

        $this->assertDatabaseCount('sizing_projects', 0);

        $sizing = SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $owner->id,
            'status' => 'draft',
            'sizing_type' => 'electric',
        ]);

        $this->actingAs($owner)->put(route('teknisi.sizing-projects.update', $sizing), [
            'project_id' => $project->id,
            'technician_user_id' => $sales->id,
            'status' => 'in_progress',
        ])->assertSessionHasErrors('technician_user_id');

        $this->assertSame($owner->id, $sizing->fresh()->technician_user_id);
        $this->assertSame('draft', $sizing->fresh()->status);
    }
}
