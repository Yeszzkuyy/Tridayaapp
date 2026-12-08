<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\LeadTaskItem;
use App\Models\Proposal;
use App\Models\User;
use App\Support\QuotationSheetPayload;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationLeadTimeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function user(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    private function lead(User $sales): Lead
    {
        $customer = Customer::create([
            'name' => 'PT Lead Time',
            'pt_group' => 'NTI',
            'status' => 'lead',
        ]);

        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'end_user',
            'opportunity_type' => 'project',
            'status' => 'hot',
            'kebutuhan' => 'Butuh CCTV',
            'need_type' => 'cctv',
            'incoming_date' => now()->toDateString(),
            'assigned_to' => $sales->id,
        ]);

        FollowUp::create([
            'customer_id' => $customer->id,
            'lead_id' => $lead->id,
            'description' => 'Follow up awal.',
            'type' => 'note',
            'created_by' => $sales->id,
        ]);

        return $lead;
    }

    public function test_sales_can_save_lead_time_preset_and_custom_duration(): void
    {
        Storage::fake('private');

        $sales = $this->user('sales', ['name' => 'Budi']);
        $lead = $this->lead($sales);

        $this->actingAs($sales)
            ->post(route('sales.proposals.store'), [
                'lead_id' => $lead->id,
                'proposal_date' => now()->toDateString(),
                'items' => [[
                    'description' => 'Kamera CCTV',
                    'quantity' => 1,
                    'unit' => 'unit',
                    'unit_price' => 1000000,
                    'lead_time' => 'Indent 2-3 Minggu',
                ]],
            ])
            ->assertRedirect();

        $proposal = Proposal::query()->latest('id')->firstOrFail();
        $item = $proposal->items()->firstOrFail();

        $this->assertSame('Indent 2-3 Minggu', $item->lead_time);

        $this->actingAs($sales)
            ->get(route('sales.proposals.preview', $proposal))
            ->assertOk()
            ->assertSee('Indent 2-3 Minggu');

        $payload = QuotationSheetPayload::build($proposal);
        $row = collect($payload['blocks'])->flatMap(fn ($block) => $block['rows'])->first();

        $this->assertSame('Indent 2-3 Minggu', $row[4]);
    }

    public function test_inside_sales_can_override_lead_time_on_quotation(): void
    {
        Storage::fake('private');

        $sales = $this->user('sales');
        $inside = $this->user('inside-sales');
        $lead = $this->lead($sales);
        $task = LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Buat quotation',
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'todo',
        ]);
        $item = LeadTaskItem::create([
            'lead_task_id' => $task->id,
            'description' => 'Kamera CCTV',
            'quantity' => 2,
            'unit' => 'unit',
            'unit_price' => 500000,
            'lead_time' => 'Ready Stock',
            'subtotal' => 1000000,
        ]);

        $this->actingAs($inside)
            ->post(route('inside-sales.quotations.store', $task), [
                'proposal_date' => now()->toDateString(),
                'customer' => $lead->customer->name,
                'letterhead_pt' => 'NTI',
                'items' => [
                    $item->id => [
                        'lead_time' => 'Indent 4-6 Minggu',
                        'unit_price' => 500000,
                        'buying_price' => 300000,
                    ],
                ],
            ])
            ->assertRedirect();

        $proposal = Proposal::query()->latest('id')->firstOrFail();
        $this->assertSame('Indent 4-6 Minggu', $proposal->items()->firstOrFail()->lead_time);
    }

    public function test_lead_time_defaults_to_ready_stock_when_empty(): void
    {
        $view = $this->blade(
            '@include("sales.proposals._lead_time_field", ["name" => "items[0][lead_time]", "value" => ""])'
        );

        $view->assertSee('Ready Stock');
        $view->assertSee('Indent');
        $view->assertSee('Custom');
    }
}
