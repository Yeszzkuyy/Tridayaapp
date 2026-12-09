<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\Proposal;
use App\Models\User;
use App\Notifications\LeadTaskNotification;
use App\Notifications\QuotationGeneratedNotification;
use App\Support\NotificationPresenter;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Alur RETAIL/PROJEK terpadu: akses Super Admin, form quotation satu pintu, dan notifikasi role-aware. */
class SalesInsideUnifiedFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function lead(User $sales, string $type = 'project'): Lead
    {
        $customer = Customer::create([
            'name' => 'PT Unified '.uniqid(),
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
            'assigned_to' => $sales->id,
            'kebutuhan' => 'Butuh CCTV 8 channel',
            'need_type' => 'cctv',
            'incoming_date' => today()->toDateString(),
        ]);
    }

    private function task(Lead $lead, User $sales, User $inside): LeadTask
    {
        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Buatkan quotation',
            'opportunity_type' => $lead->opportunity_type,
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'waiting_inside_sales',
        ]);
    }

    public function test_super_admin_can_open_marketing_sales_and_inside_sales_modules_without_403(): void
    {
        $superAdmin = $this->userWithRole('super-admin');
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->lead($sales);
        $task = $this->task($lead, $sales, $inside);

        $urls = [
            route('leads.create'),
            route('sales.proposals.create', ['lead_id' => $lead->id]),
            route('inside-sales.requests.index'),
            route('inside-sales.requests.show', $task),
            route('inside-sales.quotations.create', $task),
            route('inside-sales.quotations.create-draft'),
            route('inside-sales.settings.spreadsheets.index'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($superAdmin)->get($url)->assertOk();
        }
    }

    public function test_marketing_retail_lead_with_pic_goes_straight_to_inside_sales_queue(): void
    {
        $marketing = $this->userWithRole('marketing');
        $aldy = $this->userWithRole('inside-sales', ['name' => 'Aldy']);
        $this->userWithRole('inside-sales', ['name' => 'Dini']);

        $this->actingAs($marketing)->post(route('leads.store'), [
            'customer_mode' => 'new',
            'customer_name' => 'PT Retail Langsung',
            'pt_group' => 'NTI',
            'segment' => 'end_user',
            'opportunity_type' => 'retail',
            'inside_sales_id' => $aldy->id,
            'kebutuhan' => 'Butuh access point',
            'need_type' => 'network',
            'incoming_date' => today()->toDateString(),
            'source' => 'whatsapp',
        ])->assertRedirect();

        $lead = Lead::query()->latest('id')->firstOrFail();
        $task = LeadTask::query()->where('lead_id', $lead->id)->firstOrFail();

        $this->assertSame($aldy->id, (int) $lead->assigned_to);
        $this->assertSame($aldy->id, (int) $task->assigned_to);
        $this->assertSame('retail', $task->opportunity_type);
        $this->assertSame('waiting_inside_sales', $task->status);
    }

    public function test_sales_and_inside_sales_use_the_same_quotation_form_component(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->lead($sales);
        $task = $this->task($lead, $sales, $inside);

        foreach ([
            route('sales.proposals.create', ['lead_id' => $lead->id]),
            route('inside-sales.quotations.create', $task),
        ] as $url) {
            $this->actingAs($inside)->get($url)
                ->assertOk()
                ->assertSee('name="project_description"', false)
                ->assertSee('name="is_retail"', false)
                ->assertSee('data-retail-placeholder', false)
                ->assertSee(__('Lihat di Maps'))
                ->assertSee(__('Contoh: Rittal for PT Aqua Klaten'));
        }
    }

    public function test_inside_sales_saving_unified_form_marks_request_quotation_ready_and_returns_result_card(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->lead($sales, 'retail');
        $task = $this->task($lead, $sales, $inside);

        $this->actingAs($inside)->post(route('sales.proposals.store'), [
            'lead_id' => $lead->id,
            'lead_task_id' => $task->id,
            'proposal_date' => today()->toDateString(),
            'letterhead_pt' => 'NTI',
            'project_description' => 'Contoh: Rittal for PT Aqua Klaten',
            'is_retail' => 1,
            'sales_owner_id' => $inside->id,
            'tax_rate' => 11,
            'items' => [[
                'description' => 'Access Point UniFi',
                'quantity' => 2,
                'unit' => 'pcs',
                'buying_price' => 1000000,
                'margin_percent' => 10,
                'unit_price' => 1100000,
                'discount_type' => 'amount',
                'discount_value' => 0,
            ]],
        ])->assertRedirect(route('lead-tasks.show', $task));

        $proposal = Proposal::query()->latest('id')->firstOrFail();
        $this->assertSame($task->id, $proposal->lead_task_id);
        $this->assertSame('Contoh: Rittal for PT Aqua Klaten', $proposal->project_description);
        $this->assertSame('quotation_ready', $task->fresh()->status);

        $this->actingAs($sales)->get(route('lead-tasks.show', $task))
            ->assertOk()
            ->assertSee($proposal->proposal_number)
            ->assertSee(__('Preview / Download PDF'))
            ->assertSee(__('Buka Spreadsheet'))
            ->assertSee(__('Kirim WhatsApp'));
    }

    public function test_notification_links_follow_the_logged_in_role(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $management = $this->userWithRole('management');
        $superAdmin = $this->userWithRole('super-admin');
        $lead = $this->lead($sales);
        $task = $this->task($lead, $sales, $inside);

        $notification = new LeadTaskNotification($task, 'created');

        $this->assertSame(
            route('inside-sales.requests.show', $task->id, false),
            $notification->toDatabase($inside)['url'],
        );
        $this->assertSame(
            route('sales.requests.index', ['tab' => 'inside-sales', 'task' => $task->id], false),
            $notification->toDatabase($sales)['url'],
        );
        $this->assertSame(
            route('manage-sales.index', [], false),
            $notification->toDatabase($management)['url'],
        );
        $this->assertSame(
            route('inside-sales.requests.show', $task->id, false),
            $notification->toDatabase($superAdmin)['url'],
        );
    }

    public function test_quotation_notification_presenter_is_role_aware(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->lead($sales, 'retail');
        $task = $this->task($lead, $sales, $inside);

        $proposal = Proposal::create([
            'lead_id' => $lead->id,
            'lead_task_id' => $task->id,
            'proposal_number' => 'Q/UNIFIED/'.uniqid(),
            'created_by' => $inside->id,
            'proposal_date' => today()->toDateString(),
            'customer' => $lead->customer->name,
            'status' => 'draft',
        ]);

        $notification = new QuotationGeneratedNotification($proposal);
        $databaseNotification = new \Illuminate\Notifications\DatabaseNotification();
        $databaseNotification->id = (string) \Illuminate\Support\Str::uuid();
        $databaseNotification->type = QuotationGeneratedNotification::class;
        $databaseNotification->data = $notification->toDatabase($sales);
        $databaseNotification->read_at = null;
        $databaseNotification->created_at = now();

        $this->assertSame(
            route('inside-sales.quotations.show', $proposal->id, false),
            NotificationPresenter::present($databaseNotification, $inside)['url'],
        );
        $this->assertSame(
            route('sales.proposals.show', $proposal->id, false),
            NotificationPresenter::present($databaseNotification, $sales)['url'],
        );
    }
}
