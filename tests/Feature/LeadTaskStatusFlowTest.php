<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Status request otomatis On Progress saat Inside Sales unggah penawaran, plus tombol Selesai. */
class LeadTaskStatusFlowTest extends TestCase
{
    use RefreshDatabase;

    private bool $seeded = false;

    private function userWithRole(string $role): User
    {
        if (! $this->seeded) {
            $this->seed(RoleAndPermissionSeeder::class);
            $this->seeded = true;
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeLead(User $sales): Lead
    {
        $customer = Customer::create(['name' => 'PT Status '.uniqid()]);

        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'cool',
            'assigned_to' => $sales->id,
            'incoming_date' => now()->toDateString(),
        ]);
    }

    private function makeTask(User $sales, User $inside, string $status = 'todo'): LeadTask
    {
        $lead = $this->makeLead($sales);

        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Buatkan penawaran',
            'description' => 'Butuh penawaran lengkap.',
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => $status,
        ]);
    }

    private function uploadQuotation(User $inside, LeadTask $task): void
    {
        $this->actingAs($inside)
            ->post(route('lead-tasks.attachments.store', $task), [
                'attachment' => UploadedFile::fake()->create('penawaran.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect();
    }

    public function test_quotation_upload_moves_todo_request_to_in_progress(): void
    {
        Storage::fake('private');
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside);

        $this->uploadQuotation($inside, $task);

        $this->assertSame('in_progress', $task->fresh()->status);
        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $task->lead_id,
            'action' => 'task_status_changed',
        ]);
    }

    public function test_quotation_upload_keeps_ahead_status(): void
    {
        Storage::fake('private');
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside, 'review');

        $this->uploadQuotation($inside, $task);

        $this->assertSame('review', $task->fresh()->status);
    }

    public function test_assignee_can_mark_request_done(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside, 'in_progress');

        $this->actingAs($inside)
            ->patch(route('lead-tasks.complete', $task))
            ->assertRedirect();

        $this->assertSame('done', $task->fresh()->status);
        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $task->lead_id,
            'action' => 'task_status_changed',
        ]);

        // Klik kedua tetap aman (tidak mengubah apa pun).
        $this->actingAs($inside)
            ->patch(route('lead-tasks.complete', $task))
            ->assertRedirect();
        $this->assertSame('done', $task->fresh()->status);
    }

    public function test_sales_creator_cannot_mark_request_done(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside, 'in_progress');

        $this->actingAs($sales)
            ->patch(route('lead-tasks.complete', $task))
            ->assertForbidden();

        $this->assertSame('in_progress', $task->fresh()->status);
    }

    public function test_done_button_only_appears_for_assignee(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside, 'in_progress');
        $completeUrl = route('lead-tasks.complete', $task);

        $this->actingAs($inside)
            ->get(route('lead-tasks.show', $task))
            ->assertOk()
            ->assertSeeText(__('Done'));

        // Inside Sales bekerja dari workspace-nya sendiri (bukan hub Sales).
        // Selama belum ada quotation, aksi utama adalah mengerjakan task,
        // bukan menutup task.
        $this->actingAs($inside)
            ->get(route('inside-sales.dashboard'))
            ->assertOk()
            ->assertSeeText(__('Kerjakan Task'))
            ->assertDontSee($completeUrl, false);

        // Sales pembuat request melihat status, tetapi tidak mendapat tombol Selesai.
        $this->actingAs($sales)
            ->get(route('sales.requests.index', ['tab' => 'inside-sales']))
            ->assertOk()
            ->assertDontSee($completeUrl, false);
    }

    public function test_request_list_view_action_has_text_label(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $this->makeTask($sales, $inside);

        $this->actingAs($inside)
            ->get(route('inside-sales.dashboard'))
            ->assertOk()
            ->assertSeeText(__('Kerjakan Task'));
    }

    public function test_sales_creator_can_cancel_request_with_confirmation(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside, 'in_progress');

        $this->actingAs($sales)
            ->post(route('lead-tasks.cancel', $task), ['reason' => 'Cancel'])
            ->assertRedirect();

        $task->refresh();
        $this->assertSame('cancelled', $task->status);
        $this->assertSame('Cancel', $task->cancel_reason);
        $this->assertNotNull($task->cancelled_at);
        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $task->lead_id,
            'action' => 'task_status_changed',
        ]);
    }

    public function test_cancel_rejects_other_words(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside, 'in_progress');

        $this->actingAs($sales)
            ->post(route('lead-tasks.cancel', $task), ['reason' => 'Customer membatalkan kebutuhan.'])
            ->assertSessionHasErrors('reason');

        $this->assertSame('in_progress', $task->fresh()->status);
    }

    public function test_inside_sales_assignee_cannot_cancel_request(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside, 'todo');

        $this->actingAs($inside)
            ->get(route('lead-tasks.show', $task))
            ->assertOk()
            ->assertDontSeeText(__('Type Cancel to confirm'))
            ->assertDontSee(route('lead-tasks.cancel', $task), false);

        $this->actingAs($inside)
            ->post(route('lead-tasks.cancel', $task), ['reason' => 'cancel'])
            ->assertForbidden();

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_other_sales_cannot_cancel_request(): void
    {
        $sales = $this->userWithRole('sales');
        $otherSales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside);

        $this->actingAs($otherSales)
            ->post(route('lead-tasks.cancel', $task), ['reason' => 'Tidak berhak.'])
            ->assertForbidden();

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_cancel_requires_reason(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside);

        $this->actingAs($sales)
            ->post(route('lead-tasks.cancel', $task))
            ->assertSessionHasErrors('reason');

        $this->assertSame('todo', $task->fresh()->status);
    }

    public function test_request_with_quotation_cannot_be_cancelled(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside, 'in_progress');

        Proposal::create([
            'lead_id' => $task->lead_id,
            'lead_task_id' => $task->id,
            'proposal_number' => 'Q/TEST/'.uniqid(),
            'created_by' => $sales->id,
            'proposal_date' => now()->toDateString(),
            'customer' => $task->lead->customer->name,
            'status' => 'draft',
        ]);

        $this->actingAs($sales)
            ->post(route('lead-tasks.cancel', $task), ['reason' => 'Sudah ada quotation.'])
            ->assertStatus(422);

        $this->assertSame('in_progress', $task->fresh()->status);
    }

    public function test_cancelled_request_is_filtered_and_not_marked_done(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $task = $this->makeTask($sales, $inside, 'todo');

        $this->actingAs($inside)
            ->get(route('lead-tasks.show', $task))
            ->assertOk()
            ->assertDontSeeText(__('Type Cancel to confirm'))
            ->assertDontSee(route('lead-tasks.cancel', $task), false);

        $this->actingAs($sales)
            ->get(route('lead-tasks.show', $task))
            ->assertOk()
            ->assertSeeText(__('Type Cancel to confirm'))
            ->assertSee(route('lead-tasks.cancel', $task), false);

        $this->actingAs($sales)
            ->post(route('lead-tasks.cancel', $task), ['reason' => 'Cancel'])
            ->assertRedirect();

        $this->actingAs($inside)
            ->get(route('inside-sales.requests.index'))
            ->assertOk()
            ->assertSeeText(__('Cancelled'));

        $this->actingAs($inside)
            ->get(route('inside-sales.requests.index', ['status' => 'cancelled']))
            ->assertOk()
            ->assertSeeText($task->title);

        $this->actingAs($inside)
            ->get(route('lead-tasks.show', $task))
            ->assertOk()
            ->assertSeeText(__('This request has been cancelled.'))
            ->assertDontSee(route('lead-tasks.complete', $task), false);
    }
}
