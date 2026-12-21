<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\LeadTaskItem;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InsideSalesRequestQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Notification::fake();
        Storage::fake('private');
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function lead(User $owner, string $type): Lead
    {
        $customer = Customer::create([
            'name' => 'PT Queue '.uniqid(),
            'pt_group' => 'NTI',
            'status' => 'lead',
            'whatsapp' => '081234567890',
            'phone' => '081234567890',
        ]);

        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'end_user',
            'opportunity_type' => $type,
            'status' => 'cool',
            'assigned_to' => $owner->id,
            'kebutuhan' => 'Butuh CCTV 8 channel',
            'need_type' => 'cctv',
            'incoming_date' => today()->toDateString(),
        ]);
    }

    private function task(Lead $lead, User $creator, User $inside, string $title): LeadTask
    {
        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => $title,
            'opportunity_type' => $lead->opportunity_type,
            'assigned_to' => $inside->id,
            'created_by' => $creator->id,
            'status' => 'waiting_inside_sales',
        ]);
    }

    private function item(LeadTask $task): LeadTaskItem
    {
        $quantity = 2;
        $unitPrice = 1100000;

        return LeadTaskItem::create([
            'lead_task_id' => $task->id,
            'description' => 'Access Point UniFi',
            'scope_of_supply' => 'AP-UNIFI',
            'lead_time' => 'Ready Stock',
            'section' => 'MATERIAL',
            'quantity' => $quantity,
            'unit' => 'pcs',
            'unit_price' => $unitPrice,
            'unit_cost' => 1000000,
            'discount' => 0,
            'subtotal' => LeadTaskItem::subtotalFor($quantity, $unitPrice, 0),
        ]);
    }

    private function quotationPayload(LeadTask $task, bool $retail): array
    {
        return [
            'lead_id' => $task->lead_id,
            'lead_task_id' => $task->id,
            'proposal_date' => today()->toDateString(),
            'letterhead_pt' => 'NTI',
            'project_description' => 'Contoh: Rittal for PT Aqua Klaten',
            'is_retail' => $retail ? 1 : 0,
            'tax_rate' => 11,
            'items' => [[
                'description' => 'Access Point UniFi',
                'quantity' => 2,
                'unit' => 'pcs',
                'buying_price' => 1000000,
                'buying_price_tax_mode' => 'exclude',
                'margin_percent' => 10,
                'roundup_step' => -5,
                'unit_price' => 1100000,
                'discount_type' => 'amount',
                'discount_value' => 0,
            ]],
        ];
    }

    public function test_request_queue_can_be_filtered_by_marketing_follow_up_and_sales_requests(): void
    {
        $marketing = $this->userWithRole('marketing', ['name' => 'Anggie']);
        $sales = $this->userWithRole('sales', ['name' => 'Arya']);
        $inside = $this->userWithRole('inside-sales', ['name' => 'Aldy']);

        $retail = $this->task(
            $this->lead($inside, 'retail'),
            $marketing,
            $inside,
            'Follow up retail dari Marketing',
        );
        $project = $this->task(
            $this->lead($sales, 'project'),
            $sales,
            $inside,
            'Request quotation dari Sales',
        );

        $this->actingAs($inside)
            ->get(route('inside-sales.requests.index'))
            ->assertOk()
            ->assertSee(__('Semua'))
            ->assertSee(__('Follow Up Inside Sales'))
            ->assertSee(__('Request Sales'))
            ->assertViewHas('counts', fn (array $counts) => $counts['all'] === 2
                && $counts['marketing'] === 1
                && $counts['sales'] === 1);

        $this->actingAs($inside)
            ->get(route('inside-sales.requests.index', ['source' => 'marketing']))
            ->assertOk()
            ->assertSee($retail->title)
            ->assertDontSee($project->title)
            ->assertViewHas('source', 'marketing');

        $this->actingAs($inside)
            ->get(route('inside-sales.requests.index', ['source' => 'sales']))
            ->assertOk()
            ->assertSee($project->title)
            ->assertDontSee($retail->title)
            ->assertViewHas('source', 'sales');
    }

    public function test_marketing_and_sales_senders_show_the_right_label_and_owner(): void
    {
        $marketing = $this->userWithRole('marketing', ['name' => 'Anggie']);
        $sales = $this->userWithRole('sales', ['name' => 'Arya']);
        $inside = $this->userWithRole('inside-sales', ['name' => 'Aldy']);

        $retailLead = $this->lead($inside, 'retail');
        $retail = $this->task($retailLead, $marketing, $inside, 'Retail Marketing');
        $projectLead = $this->lead($sales, 'project');
        $project = $this->task($projectLead, $sales, $inside, 'Project Sales');

        $this->assertSame(__('Dari Marketing: :name', ['name' => 'Anggie']), $retail->fresh()->senderLabel());
        $this->assertSame($inside->id, $retail->fresh()->salesOwner()->id);

        $this->assertSame(__('Request dari Sales: :name', ['name' => 'Arya']), $project->fresh()->senderLabel());
        $this->assertSame($sales->id, $project->fresh()->salesOwner()->id);

        $this->actingAs($inside)
            ->get(route('inside-sales.requests.index'))
            ->assertOk()
            ->assertSee(__('Dari Marketing: :name', ['name' => 'Anggie']))
            ->assertSee(__('Request dari Sales: :name', ['name' => 'Arya']))
            ->assertSee(__('PIC / Sales Owner'));

        $this->actingAs($inside)
            ->get(route('inside-sales.requests.show', $retail))
            ->assertOk()
            ->assertSee(__('Dari Marketing: :name', ['name' => 'Anggie']))
            ->assertSee(__('PIC Inside Sales'))
            ->assertSee('Aldy');

        $this->actingAs($inside)
            ->get(route('inside-sales.requests.show', $project))
            ->assertOk()
            ->assertSee(__('Request dari Sales: :name', ['name' => 'Arya']))
            ->assertSee(__('Sales Owner'))
            ->assertSee('Arya');
    }

    public function test_dashboard_sales_column_separates_marketing_pic_and_sales_sender(): void
    {
        $marketing = $this->userWithRole('marketing', ['name' => 'Anggie']);
        $sales = $this->userWithRole('sales', ['name' => 'Irfan']);
        $inside = $this->userWithRole('inside-sales', ['name' => 'Dini']);

        $retail = $this->task(
            $this->lead($inside, 'retail'),
            $marketing,
            $inside,
            'Retail quotation follow-up - PT Contoh',
        );
        $project = $this->task(
            $this->lead($sales, 'project'),
            $sales,
            $inside,
            'Request quotation dari Sales',
        );

        $this->assertSame($inside->id, $retail->fresh()->salesColumnUser()->id);
        $this->assertSame(__('Marketing: :name', ['name' => 'Anggie']), $retail->fresh()->salesColumnSubtitle());
        $this->assertSame($sales->id, $project->fresh()->salesColumnUser()->id);
        $this->assertSame(__('Request Sales'), $project->fresh()->salesColumnSubtitle());
        $this->assertNotSame($marketing->id, $retail->fresh()->salesColumnUser()->id);

        $this->actingAs($inside)
            ->get(route('inside-sales.dashboard'))
            ->assertOk()
            ->assertSee('Dini')
            ->assertSee(__('Marketing: :name', ['name' => 'Anggie']))
            ->assertSee('Irfan')
            ->assertSee(__('Request Sales'))
            ->assertViewHas('tasks', fn ($tasks) => $tasks->every(
                fn ($task) => $task->relationLoaded('assignedTo')
                    && $task->relationLoaded('creator')
                    && $task->relationLoaded('lead')
            ));
    }

    public function test_inside_sales_can_open_and_store_quotation_for_marketing_and_sales_tasks(): void
    {
        $marketing = $this->userWithRole('marketing', ['name' => 'Anggie']);
        $sales = $this->userWithRole('sales', ['name' => 'Arya']);
        $inside = $this->userWithRole('inside-sales', ['name' => 'Aldy']);

        $retailTask = $this->task(
            $this->lead($inside, 'retail'),
            $marketing,
            $inside,
            'Retail Marketing',
        );
        $this->item($retailTask);

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create', $retailTask))
            ->assertOk()
            ->assertSee('name="sales_owner_id"', false);

        $this->actingAs($inside)
            ->post(route('sales.proposals.store'), $this->quotationPayload($retailTask, true))
            ->assertRedirect(route('lead-tasks.show', $retailTask));

        $retailProposal = Proposal::query()->latest('id')->firstOrFail();
        $this->assertSame($retailTask->id, $retailProposal->lead_task_id);
        $this->assertSame($inside->id, (int) $retailProposal->sales_owner_id);

        $projectTask = $this->task(
            $this->lead($sales, 'project'),
            $sales,
            $inside,
            'Project Sales',
        );
        $this->item($projectTask);

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create', $projectTask))
            ->assertOk();

        $this->actingAs($inside)
            ->post(route('sales.proposals.store'), $this->quotationPayload($projectTask, false))
            ->assertRedirect(route('lead-tasks.show', $projectTask));

        $projectProposal = Proposal::query()->latest('id')->firstOrFail();
        $this->assertSame($projectTask->id, $projectProposal->lead_task_id);
        $this->assertSame($sales->id, (int) $projectProposal->sales_owner_id);
    }

    public function test_super_admin_can_open_quotation_from_marketing_and_sales_tasks(): void
    {
        $marketing = $this->userWithRole('marketing', ['name' => 'Anggie']);
        $sales = $this->userWithRole('sales', ['name' => 'Arya']);
        $inside = $this->userWithRole('inside-sales', ['name' => 'Aldy']);
        $superAdmin = $this->userWithRole('super-admin');

        $retailTask = $this->task($this->lead($inside, 'retail'), $marketing, $inside, 'Retail Marketing');
        $projectTask = $this->task($this->lead($sales, 'project'), $sales, $inside, 'Project Sales');

        foreach ([$retailTask, $projectTask] as $task) {
            $this->actingAs($superAdmin)
                ->get(route('inside-sales.quotations.create', $task))
                ->assertOk();
        }
    }

    public function test_multi_role_inside_sales_with_sales_pt_can_open_and_store_quotation_for_assigned_task(): void
    {
        $sales = $this->userWithRole('sales', ['name' => 'Arya']);
        $inside = User::factory()->create(['name' => 'Aldy'])
            ->assignRole(['inside-sales', 'sales-nti']);
        $lead = $this->lead($sales, 'project');
        $task = $this->task($lead, $sales, $inside, 'Request quotation dari Sales');
        $this->item($task);

        $unrelatedLead = $this->lead($sales, 'project');

        $this->assertTrue($inside->can('view', $lead));
        $this->assertFalse($inside->can('view', $unrelatedLead));

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create', $task))
            ->assertOk();

        $this->actingAs($inside)
            ->post(route('sales.proposals.store'), $this->quotationPayload($task, false))
            ->assertRedirect(route('lead-tasks.show', $task));

        $this->assertDatabaseHas('proposals', [
            'lead_id' => $lead->id,
            'lead_task_id' => $task->id,
            'sales_owner_id' => $sales->id,
        ]);
    }

    public function test_sales_without_inside_permission_still_cannot_open_or_store_the_quotation(): void
    {
        $sales = $this->userWithRole('sales', ['name' => 'Arya']);
        $inside = $this->userWithRole('inside-sales', ['name' => 'Aldy']);
        $task = $this->task($this->lead($sales, 'project'), $sales, $inside, 'Project Sales');
        $this->item($task);

        $this->actingAs($sales)
            ->get(route('inside-sales.quotations.create', $task))
            ->assertForbidden();

        $this->actingAs($sales)
            ->post(route('inside-sales.quotations.store', $task), $this->quotationPayload($task, false))
            ->assertForbidden();
    }
}
