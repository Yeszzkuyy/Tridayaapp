<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InsideSalesArchiveFolder;
use App\Models\InsideSalesTodo;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\Proposal;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use App\Models\WorkType;
use App\Support\PageContext;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InsideSalesDivisionMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    private function makeTask(User $sales, User $inside, string $title = 'Buatkan quotation firewall'): LeadTask
    {
        $customer = Customer::create([
            'name' => 'PT Menu Inside Sales',
            'pt_group' => 'NTI',
            'created_by' => $sales->id,
        ]);

        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
        ]);

        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => $title,
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'todo',
            'priority' => 'high',
            'due_date' => today()->addDay(),
        ]);
    }

    private function makeProposal(LeadTask $task, User $creator, string $number, string $status = 'draft', string $company = 'NTI'): Proposal
    {
        return Proposal::create([
            'lead_id' => $task->lead_id,
            'lead_task_id' => $task->id,
            'is_latest' => true,
            'proposal_number' => $number,
            'company_code' => $company,
            'revision_number' => 0,
            'created_by' => $creator->id,
            'proposal_date' => today(),
            'customer' => $task->lead->customer->name,
            'letterhead_pt' => $company,
            'grand_total' => 15000000,
            'status' => $status,
        ]);
    }

    public function test_inside_sales_menu_is_separate_and_all_pages_render(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $this->makeTask($sales, $inside);

        $dashboard = $this->actingAs($inside)->get(route('inside-sales.dashboard'))->assertOk();
        $dashboard->assertSee(route('inside-sales.requests.index'), false)
            ->assertSee(route('inside-sales.customers.index'), false)
            ->assertSee(route('inside-sales.todos.index'), false)
            ->assertSee(route('inside-sales.quotations.index'), false)
            ->assertDontSee(route('inside-sales.quotations.create-draft'), false)
            ->assertDontSee(route('inside-sales.quotations.recap'), false)
            ->assertSee(__('Quotation List & Rekap'))
            ->assertDontSee('Quotation Recap')
            ->assertSee(route('inside-sales.projects.documents'), false)
            ->assertSee(route('inside-sales.projects.archives'), false)
            ->assertDontSee(route('inside-sales.settings.spreadsheets.index'), false)
            ->assertDontSee('Spreadsheet & API Settings')
            ->assertSee('data-sb-group="inside-sales"', false)
            ->assertDontSee('data-sb-group="sales"', false)
            ->assertSee('x-html="$store.workspace.iconSvg(tab.icon)"', false)
            ->assertSee('$store.workspace.deptBadge(tab.dept)', false);

        foreach ([
            'inside-sales/dashboard',
            'inside-sales/requests',
            'inside-sales/customers',
            'inside-sales/todos',
            'inside-sales/quotations',
            'inside-sales/projects/documents',
            'inside-sales/projects/archives',
        ] as $key) {
            $dashboard->assertSee('data-workspace-key="'.$key.'"', false);
            $dashboard->assertSee('data-workspace-dot="bg-', false);
        }

        $archive = $this->actingAs($inside)->get(route('inside-sales.projects.archives'))->assertOk();
        $archive->assertSee('x-data', false)
            ->assertSee('$dispatch(\'open-modal\', \'create-folder\')', false);

        foreach ([
            route('inside-sales.requests.index'),
            route('inside-sales.customers.index'),
            route('inside-sales.todos.index'),
            route('inside-sales.quotations.index'),
            route('inside-sales.quotations.create-draft'),
            route('inside-sales.projects.documents'),
            route('inside-sales.projects.archives'),
        ] as $url) {
            $this->actingAs($inside)->get($url)->assertOk();
        }

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.recap', ['company_code' => 'NTI', 'status' => 'draft']))
            ->assertRedirect(route('inside-sales.quotations.index', ['company_code' => 'NTI', 'status' => 'draft']));
    }

    public function test_page_context_names_inside_sales_submenus(): void
    {
        $inside = $this->userWithRole('inside-sales');

        foreach ([
            '/inside-sales/quotations' => __('Quotation List & Rekap'),
            '/inside-sales/quotations/create' => __('Create Quotation'),
            '/inside-sales/quotations/recap' => __('Quotation List & Rekap'),
            '/inside-sales/projects/documents' => 'Project Documents',
            '/inside-sales/projects/archives' => 'Folders & Letter Archive',
        ] as $path => $label) {
            $request = Request::create($path, 'GET');
            $request->setUserResolver(fn () => $inside);
            $route = app('router')->getRoutes()->match($request);
            $request->setRouteResolver(fn () => $route);

            $context = PageContext::forRequest($request);

            $this->assertSame('ISD', $context['deptCode'], $path);
            $this->assertSame($label, $context['tabLabel'], $path);
        }
    }

    public function test_quotation_menu_urls_render_distinct_pages(): void
    {
        $inside = $this->userWithRole('inside-sales');

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.index'))
            ->assertOk()
            ->assertSee(__('Quotation List & Rekap'));

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->assertSee(__('Create Retail Quotation'))
            ->assertSeeInOrder([
                'href="'.route('inside-sales.quotations.index').'"',
                'aria-current="page"',
            ], false)
            ->assertDontSee(route('inside-sales.quotations.create-draft'), false);

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.recap'))
            ->assertRedirect(route('inside-sales.quotations.index'));
    }

    public function test_sales_without_inside_permission_cannot_open_inside_sales_pages(): void
    {
        $sales = $this->userWithRole('sales');

        foreach ([
            route('inside-sales.dashboard'),
            route('inside-sales.requests.index'),
            route('inside-sales.todos.index'),
            route('inside-sales.quotations.index'),
            route('inside-sales.projects.documents'),
            route('inside-sales.projects.archives'),
        ] as $url) {
            $this->actingAs($sales)->get($url)->assertForbidden();
        }
    }

    public function test_super_admin_can_open_inside_sales_pages(): void
    {
        $admin = $this->userWithRole('super-admin');

        foreach ([
            route('inside-sales.dashboard'),
            route('inside-sales.requests.index'),
            route('inside-sales.todos.index'),
            route('inside-sales.quotations.index'),
            route('inside-sales.projects.archives'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_todo_crud_is_scoped_to_the_logged_in_user(): void
    {
        $owner = $this->userWithRole('inside-sales');
        $other = $this->userWithRole('inside-sales');

        $this->actingAs($owner)->post(route('inside-sales.todos.store'), [
            'title' => 'Follow up quotation NTI',
            'due_date' => today()->toDateString(),
        ])->assertRedirect();

        $todo = InsideSalesTodo::firstOrFail();
        $this->assertSame($owner->id, $todo->user_id);
        $this->assertFalse($todo->is_done);

        $this->actingAs($owner)
            ->get(route('inside-sales.todos.index'))
            ->assertOk()
            ->assertSee('Follow up quotation NTI')
            ->assertSee('Pending Tasks');

        $this->actingAs($other)->patch(route('inside-sales.todos.toggle', $todo))->assertForbidden();
        $this->actingAs($other)->delete(route('inside-sales.todos.destroy', $todo))->assertForbidden();

        $this->actingAs($owner)->patch(route('inside-sales.todos.toggle', $todo))->assertRedirect();
        $this->assertTrue($todo->fresh()->is_done);

        $this->actingAs($owner)
            ->get(route('inside-sales.todos.index'))
            ->assertOk()
            ->assertSee('Follow up quotation NTI')
            ->assertSee('Completed');

        $this->actingAs($owner)->delete(route('inside-sales.todos.destroy', $todo))->assertRedirect();
        $this->assertDatabaseMissing('inside_sales_todos', ['id' => $todo->id]);
    }

    public function test_archive_folder_and_file_crud(): void
    {
        Storage::fake('private');
        $inside = $this->userWithRole('inside-sales');

        $this->actingAs($inside)->post(route('inside-sales.projects.archives.folders.store'), [
            'name' => 'Surat Vendor NTI',
            'pt_group' => 'NTI',
            'description' => 'Arsip surat masuk dan keluar.',
        ])->assertRedirect();

        $folder = InsideSalesArchiveFolder::firstOrFail();

        $this->actingAs($inside)->put(route('inside-sales.projects.archives.folders.update', $folder), [
            'name' => 'Surat Vendor NTI 2026',
            'pt_group' => 'NTI',
            'description' => 'Arsip surat masuk dan keluar.',
        ])->assertRedirect();
        $this->assertDatabaseHas('inside_sales_archive_folders', [
            'id' => $folder->id,
            'name' => 'Surat Vendor NTI 2026',
        ]);

        $this->actingAs($inside)->post(route('inside-sales.projects.archives.files.store', $folder), [
            'title' => 'Surat Penawaran Vendor',
            'file' => UploadedFile::fake()->create('surat-penawaran.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $file = $folder->files()->firstOrFail();
        Storage::disk('private')->assertExists($file->file_path);

        $this->actingAs($inside)->get(route('inside-sales.projects.archives.files.download', $file))->assertOk();

        $this->actingAs($inside)->delete(route('inside-sales.projects.archives.files.destroy', $file))->assertRedirect();
        $this->assertDatabaseMissing('inside_sales_archive_files', ['id' => $file->id]);
        Storage::disk('private')->assertMissing($file->file_path);

        $this->actingAs($inside)->delete(route('inside-sales.projects.archives.folders.destroy', $folder))->assertRedirect();
        $this->assertDatabaseMissing('inside_sales_archive_folders', ['id' => $folder->id]);
    }

    public function test_quotation_recap_filters_by_company_and_status(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside);

        $nti = $this->makeProposal($task, $sales, '001/NTI-AS/2026', 'draft', 'NTI');

        $secondTask = $this->makeTask($sales, $inside, 'Quotation kedua');
        $mgk = $this->makeProposal($secondTask, $sales, '002/MGK-AS/2026', 'accepted', 'MGK');

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.recap', ['company_code' => 'MGK']))
            ->assertRedirect(route('inside-sales.quotations.index', ['company_code' => 'MGK']));

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.index', ['company_code' => 'MGK']))
            ->assertOk()
            ->assertSee($mgk->proposal_number)
            ->assertDontSee($nti->proposal_number);

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.recap', ['status' => 'draft']))
            ->assertRedirect(route('inside-sales.quotations.index', ['status' => 'draft']));

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee($nti->proposal_number)
            ->assertDontSee($mgk->proposal_number);
    }

    public function test_inside_sales_quotation_list_includes_quotation_from_assigned_task(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside);
        $own = $this->makeProposal($task, $sales, '003/NTI-AS/2026');

        $otherSales = $this->userWithRole('sales');
        $otherInside = $this->userWithRole('inside-sales');
        $otherTask = $this->makeTask($otherSales, $otherInside, 'Quotation sales lain');
        $other = $this->makeProposal($otherTask, $otherSales, '004/NTI-AS/2026');

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.index'))
            ->assertOk()
            ->assertSee($own->proposal_number)
            ->assertDontSee($other->proposal_number);
    }

    public function test_dashboard_shows_quotation_status_and_daily_reminder(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside);
        $this->makeProposal($task, $sales, '005/NTI-AS/2026', 'ready');

        InsideSalesTodo::create([
            'user_id' => $inside->id,
            'title' => 'Kirim quotation ke customer',
            'due_date' => today(),
        ]);

        $this->actingAs($inside)
            ->get(route('inside-sales.dashboard'))
            ->assertOk()
            ->assertSee('Draft Quotation')
            ->assertSee('Ready to Send')
            ->assertSee('Kirim quotation ke customer')
            ->assertSee('Daily Reminders');
    }

    public function test_inside_sales_can_open_assigned_quotation_and_customer_detail(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside);
        $proposal = $this->makeProposal($task, $sales, '007/NTI-AS/2026');

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.show', $proposal))
            ->assertOk()
            ->assertSee($proposal->proposal_number);

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.edit', $proposal))
            ->assertOk();

        $this->actingAs($inside)
            ->get(route('inside-sales.customers.show', $task->lead->customer))
            ->assertOk()
            ->assertSee($task->lead->customer->name);
    }

    public function test_archive_folder_accepts_general_company_and_rejects_unknown_pt(): void
    {
        $inside = $this->userWithRole('inside-sales');

        $this->actingAs($inside)->post(route('inside-sales.projects.archives.folders.store'), [
            'name' => 'Surat Umum',
            'pt_group' => 'UMUM',
            'description' => 'Arsip lintas PT.',
        ])->assertRedirect();

        $folder = InsideSalesArchiveFolder::firstOrFail();
        $this->assertSame('UMUM', $folder->pt_group);

        $this->actingAs($inside)
            ->get(route('inside-sales.projects.archives', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('Surat Umum')
            ->assertSee('General');

        $this->actingAs($inside)->post(route('inside-sales.projects.archives.folders.store'), [
            'name' => 'Folder Salah PT',
            'pt_group' => 'XXX',
        ])->assertSessionHasErrors('pt_group');
    }

    public function test_archive_supports_subfolders_breadcrumb_and_cascade_delete(): void
    {
        Storage::fake('private');
        $inside = $this->userWithRole('inside-sales');

        $this->actingAs($inside)->post(route('inside-sales.projects.archives.folders.store'), [
            'name' => 'Surat Penawaran',
            'pt_group' => 'NTI',
        ])->assertRedirect();
        $root = InsideSalesArchiveFolder::firstOrFail();

        $this->actingAs($inside)->post(route('inside-sales.projects.archives.folders.store'), [
            'name' => '2026',
            'parent_id' => $root->id,
            // PT dari parent harus menang walau input mencoba PT lain.
            'pt_group' => 'MGK',
        ])->assertRedirect();

        $child = InsideSalesArchiveFolder::where('name', '2026')->firstOrFail();
        $this->assertSame($root->id, $child->parent_id);
        $this->assertSame('NTI', $child->pt_group);
        $this->assertTrue($child->parent->is($root));

        $this->actingAs($inside)
            ->get(route('inside-sales.projects.archives', ['folder' => $root->id]))
            ->assertOk()
            ->assertSee('name="parent_id" value="'.$root->id.'"', false)
            ->assertSee('Surat Penawaran')
            ->assertSee('2026')
            ->assertSee('Subfolders');

        $this->actingAs($inside)
            ->get(route('inside-sales.projects.archives', ['folder' => $child->id]))
            ->assertOk()
            ->assertSee('Root')
            ->assertSee('Surat Penawaran')
            ->assertSee('2026');

        $this->actingAs($inside)->post(route('inside-sales.projects.archives.files.store', $child), [
            'title' => 'Penawaran 2026',
            'file' => UploadedFile::fake()->create('penawaran-2026.pdf', 90, 'application/pdf'),
        ])->assertRedirect();

        $file = $child->files()->firstOrFail();
        Storage::disk('private')->assertExists($file->file_path);

        // Nama sama di sibling yang sama ditolak.
        $this->actingAs($inside)->post(route('inside-sales.projects.archives.folders.store'), [
            'name' => '2026',
            'parent_id' => $root->id,
        ])->assertSessionHasErrors('name');

        // Hapus root ikut menghapus subfolder dan file fisiknya.
        $this->actingAs($inside)
            ->delete(route('inside-sales.projects.archives.folders.destroy', $root))
            ->assertRedirect();

        $this->assertDatabaseMissing('inside_sales_archive_folders', ['id' => $root->id]);
        $this->assertDatabaseMissing('inside_sales_archive_folders', ['id' => $child->id]);
        $this->assertDatabaseMissing('inside_sales_archive_files', ['id' => $file->id]);
        Storage::disk('private')->assertMissing($file->file_path);
    }

    public function test_archive_page_shows_selected_folder_and_file(): void
    {
        Storage::fake('private');
        $inside = $this->userWithRole('inside-sales');

        $this->actingAs($inside)->post(route('inside-sales.projects.archives.folders.store'), [
            'name' => 'Arsip Kontrak MGK',
            'pt_group' => 'MGK',
        ])->assertRedirect();

        $folder = InsideSalesArchiveFolder::firstOrFail();

        $this->actingAs($inside)->post(route('inside-sales.projects.archives.files.store', $folder), [
            'title' => 'Kontrak Kerja Sama',
            'file' => UploadedFile::fake()->create('kontrak.docx', 80, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertRedirect();

        $this->actingAs($inside)
            ->get(route('inside-sales.projects.archives', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('Arsip Kontrak MGK')
            ->assertSee('Kontrak Kerja Sama');
    }

    public function test_project_documents_page_shows_administrative_completeness(): void
    {
        $inside = $this->userWithRole('inside-sales');
        $sales = $this->userWithRole('sales');

        $customer = Customer::create([
            'name' => 'PT Dokumen Proyek',
            'pt_group' => 'MGK',
            'created_by' => $sales->id,
        ]);
        $workType = WorkType::create(['name' => 'Instalasi Jaringan']);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'MGK',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
        ]);
        $proposal = Proposal::create([
            'lead_id' => $lead->id,
            'is_latest' => true,
            'proposal_number' => '006/MGK-AS/2026',
            'company_code' => 'MGK',
            'revision_number' => 0,
            'created_by' => $sales->id,
            'proposal_date' => today(),
            'customer' => $customer->name,
            'letterhead_pt' => 'MGK',
            'grand_total' => 20000000,
            'status' => 'accepted',
            'po_number' => 'PO-MGK-001',
        ]);
        $project = Project::create([
            'customer_id' => $customer->id,
            'sales_user_id' => $sales->id,
            'work_type_id' => $workType->id,
            'proposal_id' => $proposal->id,
            'project_name' => 'Proyek Jaringan Kantor',
            'project_code' => 'PRJ-MGK-001',
        ]);

        ProjectDocument::create([
            'project_id' => $project->id,
            'customer_id' => $customer->id,
            'title' => 'SPK Instalasi',
            'file_name' => 'SPK-001.pdf',
            'file_path' => 'documents/spk-001.pdf',
            'uploaded_by' => $inside->id,
        ]);

        $this->actingAs($inside)
            ->get(route('inside-sales.projects.documents'))
            ->assertOk()
            ->assertSee('Proyek Jaringan Kantor')
            ->assertSee('2/4');
    }
}
