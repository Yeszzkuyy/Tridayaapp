<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationFileNameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
    }

    private function sales(): User
    {
        $user = User::factory()->create(['name' => 'Adi Santosa', 'initials' => 'AS']);
        $user->assignRole('sales');

        return $user;
    }

    private function management(): User
    {
        return User::factory()->create()->assignRole('management');
    }

    private function lead(User $sales, string $customer = 'PT Elang Sukses', string $pt = 'NTI'): Lead
    {
        $customerRow = Customer::create(['name' => $customer, 'pt_group' => $pt]);
        $lead = Lead::create([
            'customer_id' => $customerRow->id,
            'pt_group' => $pt,
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
        ]);

        FollowUp::create([
            'customer_id' => $customerRow->id,
            'lead_id' => $lead->id,
            'description' => 'Follow up awal.',
            'type' => 'note',
            'created_by' => $sales->id,
        ]);

        return $lead;
    }

    private function payload(Lead $lead, string $description = "APC\n- Spesifikasi 42U"): array
    {
        return [
            'lead_id' => $lead->id,
            'proposal_date' => now()->toDateString(),
            'items' => [[
                'description' => $description,
                'quantity' => 1,
                'unit' => 'unit',
                'unit_price' => 5000000,
                'discount' => 0,
            ]],
        ];
    }

    public function test_create_form_shows_editable_custom_file_name_with_default(): void
    {
        $sales = $this->sales();
        $lead = $this->lead($sales);

        $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->assertSee('Nama File / Tab Spreadsheet')
            ->assertSee('name="custom_file_name"', false)
            ->assertSee('value="001 - Quotation - PT Elang Sukses"', false);
    }

    public function test_request_29_store_starts_at_001_per_sales_pt_and_year(): void
    {
        $sales = $this->sales();
        $otherSales = User::factory()->create(['name' => 'Sales Lain', 'initials' => 'SL']);
        $otherSales->assignRole('sales');
        $management = $this->management();
        $lead = $this->lead($sales, 'PT Prima Teknologi', 'MGK');
        $lead->update(['opportunity_type' => 'retail']);
        $year = (int) now()->year;

        $task = LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Retail quotation follow-up - PT Prima Teknologi',
            'opportunity_type' => 'retail',
            'assigned_to' => $sales->id,
            'created_by' => $management->id,
            'status' => 'waiting_inside_sales',
        ]);

        // Quotation Sales lain di PT & tahun yang sama tidak ikut menaikkan urutan.
        Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $otherSales->id,
            'created_by' => $otherSales->id,
            'proposal_number' => '017-MGK-SL/'.$year,
            'sequence_number' => 17,
            'revision_number' => 0,
            'company_code' => 'MGK',
            'quotation_year' => $year,
            'user_initials' => 'SL',
            'proposal_date' => now()->toDateString(),
            'customer' => 'PT Lain',
            'status' => 'draft',
        ]);

        $this->actingAs($management)
            ->post(route('sales.proposals.store'), array_merge($this->payload($lead), [
                'lead_task_id' => $task->id,
                'letterhead_pt' => 'MGK',
                'is_retail' => 1,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $proposal = Proposal::query()->latest('id')->firstOrFail();
        $this->assertSame('001-MGK-AS/'.$year, $proposal->proposal_number);
        $this->assertSame(1, (int) $proposal->sequence_number);
        $this->assertSame('001 - APC - PT Prima Teknologi', $proposal->custom_file_name);
        $this->assertSame($sales->id, (int) $proposal->sales_owner_id);
        $this->assertSame($task->id, (int) $proposal->lead_task_id);
    }

    public function test_store_and_update_use_final_custom_file_name_for_pdf_download(): void
    {
        $sales = $this->sales();
        $management = $this->management();
        $lead = $this->lead($sales);

        $this->actingAs($management)
            ->post(route('sales.proposals.store'), $this->payload($lead))
            ->assertRedirect();

        $proposal = Proposal::firstOrFail();
        $this->assertSame('001 - APC - PT Elang Sukses', $proposal->custom_file_name);
        $this->assertSame('001/NTI-AS/'.now()->year, $proposal->proposal_number);

        $this->actingAs($sales)
            ->put(route('sales.proposals.update', $proposal), array_merge($this->payload($lead), [
                'custom_file_name' => '001 - APC Rak - PT Elang Sukses',
            ]))
            ->assertRedirect();

        $this->assertSame('001 - APC Rak - PT Elang Sukses', $proposal->fresh()->custom_file_name);

        $response = $this->actingAs($sales)->get(route('sales.proposals.pdf', $proposal));
        $response->assertOk();
        $this->assertStringContainsString(
            '001 - APC Rak - PT Elang Sukses.pdf',
            (string) $response->headers->get('content-disposition'),
        );
    }
}
