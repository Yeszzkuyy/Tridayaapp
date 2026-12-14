<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EstimatorRequest;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\Proposal;
use App\Models\User;
use App\Notifications\LeadTaskNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Request dokumen (tender) dari Sales ke Inside Sales: jenis request
 * tersimpan, hasil dokumen diunggah sebagai file, dan Sales pembuat request
 * boleh menerima dokumen setelah status Review.
 */
class LeadTaskDocumentRequestTest extends TestCase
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

    private function makeLead(User $sales): Lead
    {
        $customer = Customer::create(['name' => 'PT Dokumen '.uniqid()]);

        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'warm',
            'assigned_to' => $sales->id,
            'incoming_date' => now()->toDateString(),
        ]);
    }

    private function makeDocumentTask(User $sales, User $inside, string $status = 'waiting_inside_sales'): LeadTask
    {
        $lead = $this->makeLead($sales);

        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Isi form tender',
            'description' => 'Form tender dari customer.',
            'request_type' => LeadTask::REQUEST_TYPE_DOCUMENT,
            'document_type' => 'tender',
            'reference_link' => 'https://tender.example.test/form',
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => $status,
        ]);
    }

    public function test_sales_creates_tender_document_request_with_link_and_format_file(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->makeLead($sales);

        $this->actingAs($sales)->post(route('lead-tasks.store'), [
            'lead_id' => $lead->id,
            'title' => 'Isi form tender Data Center',
            'description' => 'Lengkapi dokumen kualifikasi.',
            'request_type' => 'document',
            'document_type' => 'tender',
            'reference_link' => 'https://tender.example.test/form?code=ABC',
            'assigned_to' => $inside->id,
            'due_date' => now()->addDays(3)->toDateString(),
            'priority' => 'high',
            'request_files' => [
                UploadedFile::fake()->create('format-tender.pdf', 100, 'application/pdf'),
            ],
        ])->assertRedirect();

        $task = LeadTask::where('lead_id', $lead->id)->firstOrFail();

        $this->assertSame('document', $task->request_type);
        $this->assertSame('tender', $task->document_type);
        $this->assertSame('https://tender.example.test/form?code=ABC', $task->reference_link);
        $this->assertSame('waiting_inside_sales', $task->status);
        $this->assertTrue($task->isDocumentRequest());
        $this->assertSame('Dokumen Tender', $task->requestTypeBadge());
        $this->assertCount(1, $task->requestFiles);
        Storage::disk('private')->assertExists($task->requestFiles->first()->file_path);

        Notification::assertSentTo($inside, LeadTaskNotification::class);
    }

    public function test_document_request_requires_document_type(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->makeLead($sales);

        $this->actingAs($sales)->post(route('lead-tasks.store'), [
            'lead_id' => $lead->id,
            'title' => 'Dokumen tanpa jenis',
            'request_type' => 'document',
            'assigned_to' => $inside->id,
        ])->assertSessionHasErrors('document_type');

        $this->assertDatabaseMissing('lead_tasks', ['title' => 'Dokumen tanpa jenis']);
    }

    public function test_document_request_rejects_not_released_document_types(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->makeLead($sales);

        foreach (['spk', 'vendor'] as $type) {
            $this->actingAs($sales)->post(route('lead-tasks.store'), [
                'lead_id' => $lead->id,
                'title' => 'Dokumen '.$type,
                'request_type' => 'document',
                'document_type' => $type,
                'assigned_to' => $inside->id,
            ])->assertSessionHasErrors('document_type');

            $this->assertDatabaseMissing('lead_tasks', ['title' => 'Dokumen '.$type]);
        }
    }

    public function test_document_request_cannot_attach_estimator_prices(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->makeLead($sales);

        $estimator = EstimatorRequest::create([
            'customer_id' => $lead->customer_id,
            'requested_by' => $sales->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        $estimator->items()->create([
            'description' => 'Switch Attach',
            'quantity' => 1,
            'unit' => 'pcs',
            'price' => 1000000,
            'status' => 'answered',
        ]);

        $this->actingAs($sales)->post(route('lead-tasks.store'), [
            'lead_id' => $lead->id,
            'title' => 'Dokumen dengan estimator',
            'request_type' => 'document',
            'document_type' => 'tender',
            'assigned_to' => $inside->id,
            'estimator_request_id' => $estimator->id,
        ])->assertStatus(422);

        $this->assertDatabaseMissing('lead_tasks', ['title' => 'Dokumen dengan estimator']);
    }

    public function test_quotation_request_keeps_queue_status_and_type(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->makeLead($sales);

        $this->actingAs($sales)->post(route('lead-tasks.store'), [
            'lead_id' => $lead->id,
            'title' => 'Buatkan penawaran',
            'request_type' => 'quotation',
            'assigned_to' => $inside->id,
        ])->assertRedirect();

        $task = LeadTask::where('lead_id', $lead->id)->firstOrFail();

        $this->assertSame('quotation', $task->request_type);
        $this->assertNull($task->document_type);
        $this->assertSame('waiting_inside_sales', $task->status);
        $this->assertFalse($task->isDocumentRequest());
    }

    public function test_inside_sales_uploads_document_result_and_requester_is_notified(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeDocumentTask($sales, $inside);

        $this->actingAs($inside)->post(route('lead-tasks.attachments.store', $task), [
            'attachment' => UploadedFile::fake()->create('tender-final.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

        $task->refresh();

        $this->assertSame('review', $task->status);
        $this->assertCount(1, $task->attachments);
        Storage::disk('private')->assertExists($task->attachments->first()->file_path);
        $this->assertSame(0, Proposal::count(), 'Request dokumen tidak boleh membuat quotation.');
        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $task->lead_id,
            'action' => 'task_status_changed',
        ]);

        Notification::assertSentTo(
            $sales,
            LeadTaskNotification::class,
            fn (LeadTaskNotification $notification) => $notification->event === 'document'
        );
    }

    public function test_sales_creator_can_accept_document_only_after_review(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeDocumentTask($sales, $inside, 'in_progress');

        // Belum Review: Sales belum boleh menutup.
        $this->actingAs($sales)
            ->patch(route('lead-tasks.complete', $task))
            ->assertForbidden();

        $task->update(['status' => 'review']);

        $this->actingAs($sales)
            ->patch(route('lead-tasks.complete', $task))
            ->assertRedirect();

        $this->assertSame('done', $task->fresh()->status);
    }

    public function test_other_sales_cannot_accept_or_view_document_request(): void
    {
        $sales = $this->userWithRole('sales');
        $otherSales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeDocumentTask($sales, $inside, 'review');

        $this->actingAs($otherSales)
            ->get(route('lead-tasks.show', $task))
            ->assertForbidden();

        $this->actingAs($otherSales)
            ->patch(route('lead-tasks.complete', $task))
            ->assertForbidden();

        $this->assertSame('review', $task->fresh()->status);
    }

    public function test_document_request_cannot_be_turned_into_quotation(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeDocumentTask($sales, $inside);

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create', $task))
            ->assertRedirect(route('lead-tasks.show', $task));

        $this->actingAs($inside)->post(route('inside-sales.quotations.store', $task), [])
            ->assertStatus(422);

        $this->assertSame(0, Proposal::count());
    }

    public function test_document_request_page_shows_document_card_and_accept_button(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeDocumentTask($sales, $inside, 'review');

        $this->actingAs($sales)
            ->get(route('lead-tasks.show', $task))
            ->assertOk()
            ->assertSeeText(__('Document Result'))
            ->assertSeeText(__('Accept Document'))
            ->assertSeeText(__('Dokumen Tender'))
            ->assertDontSeeText(__('Buat Quotation'));
    }
}
