<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTechnicianSelectTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('lead-technician');

        return $user;
    }

    public function test_store_and_edit_use_technician_selection(): void
    {
        $manager = $this->manager();
        $this->actingAs($manager);

        $a = User::factory()->create(['name' => 'Teknisi Satu']);
        $a->assignRole('technician');
        $b = User::factory()->create(['name' => 'Teknisi Dua']);
        $b->assignRole('technician');

        // Project dibuat dari Lead; PIC & support dipilih lewat user id.
        $customer = \App\Models\Customer::create(['name' => 'PT X']);
        $lead = Lead::create(['customer_id' => $customer->id, 'pt_group' => 'NTI', 'status' => 'warm']);

        $this->post(route('projects.store'), [
            'lead_id' => $lead->id,
            'project_name' => 'Project Uji Pilih Teknisi',
            'work_type_id' => \App\Models\WorkType::create(['name' => 'Instalasi'])->id,
            'teknisi_user_id' => $a->id,
            'support_user_ids' => [$b->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $project = \App\Models\Project::where('project_name', 'Project Uji Pilih Teknisi')->firstOrFail();
        $this->assertSame('Teknisi Satu', $project->pic_engineer);
        $this->assertSame('Teknisi Dua', $project->support_technicians);

        // Form edit menampilkan dropdown berisi daftar teknisi
        $this->get(route('projects.edit', $project))
            ->assertOk()
            ->assertSee(__('- Pilih Teknisi -'))
            ->assertSee('Teknisi Satu')
            ->assertSee('Teknisi Dua');

        // Update dengan beberapa support sekaligus + status manual Hold.
        // Status Done/On Progress dikelola workflow, bukan form edit.
        $hold = \App\Models\ProjectStatus::create(['name' => 'Hold', 'color' => 'red', 'sort_order' => 2]);

        $this->put(route('projects.update', $project), [
            'project_name' => 'Project Uji Pilih Teknisi',
            'customer_id' => $project->customer_id,
            'work_type_id' => $project->work_type_id,
            'pic_engineer' => 'Teknisi Dua',
            'support_technicians' => ['Teknisi Satu', 'Teknisi Dua'],
            'project_status_id' => $hold->id,
        ])->assertRedirect();

        $project->refresh();
        $this->assertSame('Teknisi Satu, Teknisi Dua', $project->support_technicians);
        $this->assertSame($hold->id, $project->project_status_id, 'Status manual Hold harus tersimpan saat update.');

        // Project berstatus non-aktif tidak boleh hilang dari daftar
        $this->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Project Uji Pilih Teknisi');
    }
}
