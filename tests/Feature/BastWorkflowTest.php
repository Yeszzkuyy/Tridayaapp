<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DocumentCategory;
use App\Models\Instalasi;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use App\Models\WorkType;
use App\Notifications\BastReadyNotification;
use App\Notifications\InstallationCompletedNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BastWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        // Role finance disiapkan oleh migrasi panel; tes ini membuatnya
        // lebih dulu agar alur BAST → Finance bisa diuji terpisah.
        if (! Role::where('name', 'finance')->exists()) {
            $role = Role::create(['name' => 'finance', 'guard_name' => 'web']);
            $role->givePermissionTo(Permission::where('name', 'view-admin')->get());
        }
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeProject(): Project
    {
        $customer = Customer::create([
            'name' => 'PT BAST Workflow '.uniqid(),
            'pt_group' => 'NTI',
        ]);

        $workType = WorkType::firstOrCreate(['name' => 'Instalasi & Aktivasi']);

        return Project::withoutEvents(fn () => Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'project_name' => 'Project BAST '.uniqid(),
            'project_code' => 'PRJ-'.uniqid(),
            'progress' => 30,
            'requires_installation' => true,
        ]));
    }

    private function makeInstallation(Project $project, string $status = 'on_progress'): Instalasi
    {
        return Instalasi::create([
            'project_id' => $project->id,
            'location' => 'Jakarta',
            'technician_pic' => 'Gilar',
            'status' => $status,
        ]);
    }

    public function test_completing_installation_requires_a_report_file(): void
    {
        $technician = $this->userWithRole('technician');
        $project = $this->makeProject();
        $instalasi = $this->makeInstallation($project);

        $this->actingAs($technician)
            ->put(route('teknisi.instalasis.update', $instalasi), [
                'project_id' => $project->id,
                'status' => 'completed',
            ])
            ->assertSessionHasErrors('report_file');

        $this->assertSame('on_progress', $instalasi->fresh()->status);
        $this->assertNull($instalasi->fresh()->completed_at);
    }

    public function test_completing_installation_sets_technical_completion_and_notifies_admin_finance(): void
    {
        Storage::fake('private');
        Notification::fake();

        $technician = $this->userWithRole('technician');
        $admin = $this->userWithRole('admin');
        $finance = $this->userWithRole('finance');
        $project = $this->makeProject();
        $instalasi = $this->makeInstallation($project);

        $this->actingAs($technician)
            ->put(route('teknisi.instalasis.update', $instalasi), [
                'project_id' => $project->id,
                'status' => 'completed',
                'report_file' => UploadedFile::fake()->create('laporan-instalasi.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('teknisi.instalasis.show', $instalasi));

        $instalasi->refresh();
        $this->assertNotNull($instalasi->completed_at);
        $this->assertSame($technician->id, $instalasi->completed_by);
        $this->assertTrue($instalasi->isTechnicallyComplete());

        Notification::assertSentTo($admin, InstallationCompletedNotification::class);
        Notification::assertSentTo($finance, InstallationCompletedNotification::class);
    }

    public function test_admin_uploads_signed_bast_and_marks_it_ready_for_finance(): void
    {
        Storage::fake('private');
        Notification::fake();

        $admin = $this->userWithRole('admin');
        $finance = $this->userWithRole('finance');
        $project = $this->makeProject();

        $this->actingAs($admin)
            ->put(route('admin.bast.update', $project), [
                'bast_number' => 'BAST-'.uniqid(),
                'bast_date' => now()->toDateString(),
                'bast_file' => UploadedFile::fake()->create('bast-signed.pdf', 100, 'application/pdf'),
                'requires_installation' => 1,
            ])
            ->assertRedirect(route('admin.bast.index'));

        $project->refresh();

        $this->assertNotNull($project->bast_document_id);
        $this->assertNotNull($project->bast_ready_at);
        $this->assertTrue($project->isBastReady());

        $document = $project->bastDocument;
        $this->assertSame('bast-signed.pdf', $document->file_name);
        $this->assertSame('bast', $document->doc_type);
        $this->assertSame('BAST', DocumentCategory::find($document->document_category_id)?->name);
        Storage::disk('private')->assertExists($document->file_path);

        Notification::assertSentTo($finance, BastReadyNotification::class);
    }

    public function test_bast_file_is_required_on_first_save(): void
    {
        Storage::fake('private');

        $admin = $this->userWithRole('admin');
        $project = $this->makeProject();

        $this->actingAs($admin)
            ->put(route('admin.bast.update', $project), [
                'bast_number' => 'BAST-'.uniqid(),
                'bast_date' => now()->toDateString(),
                'requires_installation' => 1,
            ])
            ->assertSessionHasErrors('bast_file');

        $project->refresh();

        $this->assertNull($project->bast_document_id);
        $this->assertNull($project->bast_ready_at);
        $this->assertFalse($project->isBastReady());
    }

    public function test_technician_cannot_upload_project_bast(): void
    {
        Storage::fake('private');

        $technician = $this->userWithRole('technician');
        $project = $this->makeProject();

        $this->actingAs($technician)
            ->put(route('admin.bast.update', $project), [
                'bast_number' => 'BAST-'.uniqid(),
                'bast_file' => UploadedFile::fake()->create('bast.pdf', 100, 'application/pdf'),
                'requires_installation' => 1,
            ])
            ->assertForbidden();

        $this->assertNull($project->fresh()->bast_document_id);
    }

    public function test_replacing_bast_file_updates_the_same_document(): void
    {
        Storage::fake('private');

        $admin = $this->userWithRole('admin');
        $project = $this->makeProject();

        $this->actingAs($admin)->put(route('admin.bast.update', $project), [
            'bast_number' => 'BAST-'.uniqid(),
            'bast_file' => UploadedFile::fake()->create('bast-v1.pdf', 100, 'application/pdf'),
            'requires_installation' => 1,
        ])->assertRedirect();

        $firstId = $project->fresh()->bast_document_id;

        $this->actingAs($admin)->put(route('admin.bast.update', $project), [
            'bast_number' => 'BAST-'.uniqid(),
            'bast_file' => UploadedFile::fake()->create('bast-v2.pdf', 100, 'application/pdf'),
            'requires_installation' => 1,
        ])->assertRedirect();

        $project->refresh();

        $this->assertSame($firstId, $project->bast_document_id);
        $this->assertSame('bast-v2.pdf', $project->bastDocument->file_name);
        $this->assertSame(1, ProjectDocument::where('doc_type', 'bast')->count());
    }

    public function test_finance_can_view_bast_list_and_document_but_cannot_edit(): void
    {
        Storage::fake('private');

        $finance = $this->userWithRole('finance');
        $admin = $this->userWithRole('admin');
        $project = $this->makeProject();

        $this->actingAs($admin)->put(route('admin.bast.update', $project), [
            'bast_number' => 'BAST-'.uniqid(),
            'bast_file' => UploadedFile::fake()->create('bast-signed.pdf', 100, 'application/pdf'),
            'requires_installation' => 1,
        ])->assertRedirect();

        $this->actingAs($finance)->get(route('admin.bast.index'))->assertOk();
        $this->actingAs($finance)->get(route('admin.bast.document', $project))->assertOk();
        $this->actingAs($finance)->get(route('admin.bast.edit', $project))->assertForbidden();
    }

    public function test_archiving_bast_document_clears_readiness_and_restoring_reattaches(): void
    {
        Storage::fake('private');

        $superAdmin = $this->userWithRole('super-admin');
        $project = $this->makeProject();

        $this->actingAs($superAdmin)->put(route('admin.bast.update', $project), [
            'bast_number' => 'BAST-'.uniqid(),
            'bast_file' => UploadedFile::fake()->create('bast-signed.pdf', 100, 'application/pdf'),
            'requires_installation' => 1,
        ])->assertRedirect();

        $document = $project->fresh()->bastDocument;
        $this->assertNotNull($document);
        $this->assertTrue($project->fresh()->isBastReady());

        $this->actingAs($superAdmin)
            ->post(route('project-documents.archive', $document))
            ->assertRedirect();

        $project->refresh();
        $this->assertNull($project->bast_document_id);
        $this->assertNull($project->bast_ready_at);
        $this->assertFalse($project->isBastReady());
        $this->assertSoftDeleted($document);

        $this->actingAs($superAdmin)
            ->patch(route('trash.restore-document', $document->id))
            ->assertRedirect();

        $project->refresh();
        $this->assertNotSoftDeleted($document);
        $this->assertSame($document->id, $project->bast_document_id);
        $this->assertTrue($project->isBastReady());
        $this->assertNotNull($project->bast_ready_at);
    }

    public function test_force_deleting_bast_document_clears_installation_link(): void
    {
        Storage::fake('private');

        $superAdmin = $this->userWithRole('super-admin');
        $customer = Customer::create(['name' => 'PT BAST Lepas '.uniqid(), 'pt_group' => 'NTI']);
        $installation = Instalasi::create([
            'customer_id' => $customer->id,
            'location' => 'Bandung',
            'status' => 'completed',
            'report_file' => 'instalasis/reports/test.pdf',
            'report_file_name' => 'test.pdf',
        ]);

        $this->actingAs($superAdmin)->put(route('teknisi.instalasis.bast', $installation), [
            'bast_number' => 'BAST-INST-'.uniqid(),
            'bast_file' => UploadedFile::fake()->create('bast.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $installation->refresh();
        $document = $installation->bastDocument;
        $this->assertNotNull($document);
        $this->assertTrue($installation->isBastReady());

        app(\App\Services\ProjectDocumentCleanup::class)->forceDelete($document);

        $installation->refresh();
        $this->assertNull($installation->bast_document_id);
        $this->assertNull($installation->bast_ready_at);
        $this->assertFalse($installation->isBastReady());
        $this->assertNull(ProjectDocument::withTrashed()->find($document->id));
    }

    public function test_soft_deleted_bast_document_is_not_considered_ready(): void
    {
        Storage::fake('private');

        $project = $this->makeProject();
        $category = DocumentCategory::firstOrCreate(['name' => 'BAST']);
        $document = ProjectDocument::create([
            'project_id' => $project->id,
            'customer_id' => $project->customer_id,
            'doc_type' => 'bast',
            'document_category_id' => $category->id,
            'file_name' => 'bast.pdf',
            'file_path' => 'bast/test.pdf',
            'uploaded_by' => auth()->id(),
        ]);

        $project->forceFill([
            'bast_number' => 'BAST-Stale',
            'bast_document_id' => $document->id,
            'bast_ready_at' => now(),
        ])->save();

        $this->assertTrue($project->fresh()->isBastReady());

        // Kasus data lama: dokumen di-soft-delete tanpa melepas tautan.
        $document->delete();

        $this->assertFalse($project->fresh()->isBastReady());
    }
}
