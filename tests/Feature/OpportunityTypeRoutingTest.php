<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpportunityTypeRoutingTest extends TestCase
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

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_mode' => 'new',
            'customer_name' => 'PT Contoh Nusantara',
            'pt_group' => 'NTI',
            'segment' => 'end_user',
            'opportunity_type' => 'retail',
            'kebutuhan' => 'Butuh CCTV 8 channel',
            'need_type' => 'cctv',
            'incoming_date' => now()->toDateString(),
            'source' => 'whatsapp',
        ], $overrides);
    }

    public function test_retail_lead_is_routed_to_inside_sales_queue(): void
    {
        $marketing = $this->user('marketing');
        $inside = $this->user('inside-sales', ['name' => 'Sinta Inside']);

        $this->actingAs($marketing)
            ->post(route('leads.store'), $this->payload())
            ->assertRedirect();

        $lead = Lead::query()->latest('id')->firstOrFail();
        $this->assertSame('retail', $lead->opportunity_type);

        $task = LeadTask::query()->where('lead_id', $lead->id)->first();

        $this->assertNotNull($task, 'Retail lead should create an Inside Sales task.');
        $this->assertSame('retail', $task->opportunity_type);
        $this->assertSame($inside->id, $task->assigned_to);
    }

    public function test_project_lead_stays_with_field_sales(): void
    {
        $marketing = $this->user('marketing');
        $sales = $this->user('sales', ['name' => 'Budi Sales']);
        $this->user('inside-sales', ['name' => 'Sinta Inside']);

        $this->actingAs($marketing)
            ->post(route('leads.store'), $this->payload([
                'opportunity_type' => 'project',
                'assigned_to' => $sales->id,
            ]))
            ->assertRedirect();

        $lead = Lead::query()->latest('id')->firstOrFail();

        $this->assertSame('project', $lead->opportunity_type);
        $this->assertSame($sales->id, $lead->assigned_to);
        $this->assertFalse(
            LeadTask::query()->where('lead_id', $lead->id)->where('opportunity_type', 'retail')->exists()
        );
    }

    public function test_lead_task_inherits_opportunity_type_from_lead(): void
    {
        $marketing = $this->user('marketing');
        $inside = $this->user('inside-sales');
        $customer = Customer::create([
            'name' => 'PT Untuk Task',
            'pt_group' => 'NTI',
            'status' => 'lead',
        ]);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'end_user',
            'opportunity_type' => 'retail',
            'status' => 'cool',
            'kebutuhan' => 'Butuh kamera',
            'need_type' => 'cctv',
            'incoming_date' => now()->toDateString(),
            'assigned_to' => $marketing->id,
        ]);

        $this->actingAs($marketing)
            ->post(route('lead-tasks.store'), [
                'lead_id' => $lead->id,
                'title' => 'Buat quotation retail',
                'assigned_to' => $inside->id,
            ])
            ->assertRedirect();

        $this->assertSame('retail', LeadTask::query()->latest('id')->firstOrFail()->opportunity_type);
    }
}
