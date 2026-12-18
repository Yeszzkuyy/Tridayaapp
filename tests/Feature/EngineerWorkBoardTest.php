<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Instalasi;
use App\Models\Lead;
use App\Models\PriceRequest;
use App\Models\Project;
use App\Models\SizingProject;
use App\Models\Survey;
use App\Models\TechnicalRequest;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EngineerWorkBoardTest extends TestCase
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

    private function makeProject(string $name = 'PT Papan Kerja'): Project
    {
        $customer = Customer::firstOrCreate(['name' => $name]);
        $workType = WorkType::firstOrCreate(['name' => 'Instalasi']);

        return Project::withoutEvents(fn () => Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'project_name' => 'Project '.$name,
        ]));
    }

    public function test_technician_sidebar_has_engineer_menus(): void
    {
        $technician = $this->userWithRole('technician');

        $html = $this->actingAs($technician)
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(route('teknisi.work.index'), $html);
        $this->assertStringContainsString(route('teknisi.jadwal'), $html);
        $this->assertStringContainsString(route('projects.index'), $html);
        $this->assertStringContainsString(route('teknisi.documents.index'), $html);

        $this->assertStringNotContainsString(route('teknisi.requests.index'), $html);
        $this->assertStringNotContainsString('Request Sales', $html);

        // Sizing punya menu sendiri, letaknya tepat di bawah Work.
        $navHtml = str_contains($html, 'id="sidebar-navigation"')
            ? substr($html, strpos($html, 'id="sidebar-navigation"'))
            : $html;
        $navHtml = substr($navHtml, 0, strpos($navHtml, '</nav>') ?: null);

        $workPos = strpos($navHtml, route('teknisi.work.index'));
        $tasksPos = strpos($navHtml, route('teknisi.tasks.index'));
        $sizingPos = strpos($navHtml, route('teknisi.sizing-projects.index'));
        $schedulePos = strpos($navHtml, route('teknisi.jadwal'));

        $this->assertNotFalse($workPos, 'Menu Work harus tampil di sidebar Teknisi.');
        $this->assertNotFalse($tasksPos, 'Menu My Tasks harus tampil di sidebar Teknisi.');
        $this->assertNotFalse($sizingPos, 'Menu Sizing harus tampil di sidebar Teknisi.');
        $this->assertNotFalse($schedulePos, 'Menu Schedule harus tampil di sidebar Teknisi.');
        $this->assertTrue($workPos < $tasksPos, 'Menu My Tasks harus berada setelah Work.');
        $this->assertTrue($tasksPos < $sizingPos, 'Menu My Tasks harus berada sebelum Sizing.');
        $this->assertTrue($sizingPos < $schedulePos, 'Menu Sizing harus berada sebelum Schedule.');
    }

    public function test_old_engineer_list_pages_redirect_to_work_board(): void
    {
        $technician = $this->userWithRole('technician');

        // Tugas Saya sekarang halaman pribadi; Work tetap menjadi daftar
        // seluruh pekerjaan engineer.
        $this->actingAs($technician)
            ->get(route('teknisi.tasks.index'))
            ->assertOk()
            ->assertSee(__('My Tasks'));

        // Requests tetap punya halaman sendiri: harga instalasi tidak
        // dipindahkan ke papan Work.
        $this->actingAs($technician)
            ->get(route('teknisi.requests.index'))
            ->assertOk()
            ->assertSee(__('Installation Price'));

        $this->actingAs($technician)
            ->get(route('teknisi.requests.index', ['tab' => 'engineer']))
            ->assertOk()
            ->assertSee(__('Engineer'));

        $this->actingAs($technician)
            ->get(route('teknisi.field-work.index', ['tab' => 'installation']))
            ->assertRedirect(route('teknisi.work.index', ['tab' => 'active', 'type' => 'installation']));
    }

    public function test_installation_price_tidak_muncul_di_work_tetapi_ada_di_requests(): void
    {
        $technician = $this->userWithRole('technician');
        $sales = $this->userWithRole('sales');
        $customer = Customer::create(['name' => 'PT Harga Bukan Work']);

        PriceRequest::create([
            'customer_id' => $customer->id,
            'requested_by' => $sales->id,
            'status' => 'waiting_lead',
        ]);

        $workHtml = $this->actingAs($technician)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('PT Harga Bukan Work', $workHtml);
        $this->assertStringNotContainsString(__('Installation Price'), $workHtml);

        $requestHtml = $this->actingAs($technician)
            ->get(route('teknisi.requests.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('PT Harga Bukan Work', $requestHtml);
        $this->assertStringContainsString(__('Installation Price'), $requestHtml);
    }

    public function test_work_board_defaults_to_all_stages(): void
    {
        $technician = $this->userWithRole('technician');

        $html = $this->actingAs($technician)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(__('All'), $html);
        $this->assertStringContainsString(__('Incoming'), $html);
        $this->assertStringContainsString(__('In progress'), $html);
        $this->assertStringContainsString(__('Completed'), $html);
    }

    public function test_work_board_paginates_across_sources_with_global_stage_counts(): void
    {
        $engineer = $this->userWithRole('lead-technician');

        for ($i = 1; $i <= 15; $i++) {
            Survey::create([
                'title' => 'Survey Board '.$i,
                'status' => 'scheduled',
                'technician_user_id' => $engineer->id,
                'survey_date' => '2026-12-20',
            ]);
        }
        $installation = Instalasi::create([
            'location' => 'Instalasi Board',
            'status' => 'scheduled',
            'technician_user_id' => $engineer->id,
            'schedule_date' => '2026-12-19',
        ]);
        Survey::create(['title' => 'Unassigned Board', 'status' => Survey::STATUS_COMPLETED]);

        $filters = ['scope' => 'mine', 'technician_id' => $engineer->id, 'project_scope' => 'non_project'];
        $this->actingAs($engineer)->get(route('teknisi.work.index', $filters))
            ->assertOk()
            ->assertViewHas('counts', ['all' => 16, 'incoming' => 0, 'active' => 16, 'done' => 0])
            ->assertViewHas('work', fn ($work) => $work->count() === 15 && $work[0]['key'] === 'installation-'.$installation->id);

        $this->get(route('teknisi.work.index', $filters + ['tab' => 'active', 'q' => 'board', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('work', fn ($work) => $work->total() === 16 && $work->count() === 1 && $work[0]['title'] === 'Survey Board 1');

        $this->get(route('teknisi.work.index', $filters + ['tab' => 'active', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('work', fn ($work) => $work->total() === 16 && $work->count() === 1 && $work[0]['title'] === 'Survey Board 1');

        $this->get(route('teknisi.work.index', ['type' => 'survey', 'technician_id' => 'unassigned', 'tab' => 'done']))
            ->assertOk()
            ->assertViewHas('work', fn ($work) => $work->total() === 1 && $work[0]['title'] === 'Unassigned Board');
    }

    public function test_lead_technician_can_update_work_but_other_engineer_cannot(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $owner = $this->userWithRole('technician');
        $other = $this->userWithRole('technician');

        $customer = Customer::create(['name' => 'PT Opsi A']);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'assigned_to' => $sales->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
        ]);
        $request = TechnicalRequest::create([
            'lead_id' => $lead->id,
            'requested_by' => $sales->id,
            'request_type' => 'survey',
            'title' => 'Survey Opsi A',
            'priority' => 'normal',
            'status' => 'assigned',
            'assigned_technician_id' => $owner->id,
            'target_date' => '2026-12-10',
        ]);

        // Engineer lain hanya boleh melihat.
        $this->actingAs($other)->get(route('teknisi.tasks.show', $request))->assertOk();
        $this->actingAs($other)
            ->post(route('sales.technical-requests.progress', $request), ['notes' => 'Coba ubah.'])
            ->assertForbidden();

        // Kepala Teknisi boleh mengubah progres.
        $this->actingAs($leadTech)
            ->post(route('sales.technical-requests.progress', $request), ['notes' => 'Mulai dikerjakan.'])
            ->assertRedirect();
        $this->assertSame('in_progress', $request->refresh()->status);
    }

    public function test_other_engineer_cannot_edit_survey_or_installation_of_another_owner(): void
    {
        $owner = $this->userWithRole('technician');
        $other = $this->userWithRole('technician');
        $leadTech = $this->userWithRole('lead-technician');
        $project = $this->makeProject();

        $survey = Survey::create([
            'project_id' => $project->id,
            'title' => 'Survey Milik Orang Lain',
            'technician_user_id' => $owner->id,
            'status' => 'scheduled',
        ]);
        $installation = Instalasi::create([
            'project_id' => $project->id,
            'location' => 'Jakarta',
            'technician_user_id' => $owner->id,
            'status' => 'scheduled',
        ]);

        $this->actingAs($other)->get(route('teknisi.surveys.edit', $survey))->assertForbidden();
        $this->actingAs($other)->get(route('teknisi.instalasis.edit', $installation))->assertForbidden();

        // Kepala Teknisi tetap boleh mengubah.
        $this->actingAs($leadTech)->get(route('teknisi.surveys.edit', $survey))->assertOk();
        $this->actingAs($leadTech)->get(route('teknisi.instalasis.edit', $installation))->assertOk();

        // Pemilik pekerjaan boleh mengubah.
        $this->actingAs($owner)->get(route('teknisi.surveys.edit', $survey))->assertOk();
        $this->actingAs($owner)->get(route('teknisi.instalasis.edit', $installation))->assertOk();
    }

    public function test_sizing_is_not_a_project_tab_anymore(): void
    {
        $technician = $this->userWithRole('technician');
        $project = $this->makeProject('PT Tab Sizing');

        SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $technician->id,
            'status' => 'draft',
        ]);

        $projectHtml = $this->actingAs($technician)
            ->get(route('projects.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString(__('Project sections'), $projectHtml);

        $sizingHtml = $this->actingAs($technician)
            ->get(route('teknisi.sizing-projects.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString(__('Project sections'), $sizingHtml);
        // Daftar Sizing tidak lagi punya tombol tambah sendiri.
        $this->assertStringNotContainsString(__('Add Sizing'), $sizingHtml);
    }
}
