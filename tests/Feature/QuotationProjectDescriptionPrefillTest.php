<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationProjectDescriptionPrefillTest extends TestCase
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

    private function makeLead(User $sales, ?string $mainProjectName, ?string $requirement = null): Lead
    {
        $customer = Customer::create([
            'name' => 'PT Project Description',
            'pt_group' => 'NTI',
        ]);

        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
            'kebutuhan' => $mainProjectName,
            'project_name' => $requirement,
        ]);
    }

    private function projectDescriptionFromHtml(string $html): string
    {
        preg_match('/<textarea[^>]*name="project_description"[^>]*>(.*?)<\/textarea>/s', $html, $matches);

        return $matches[1] ?? '';
    }

    public function test_sales_create_quotation_prefills_project_description_from_main_lead_column_not_optional_requirement(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead(
            $sales,
            'Mobotix for Teknologi Karya Terpadu',
            'Requirement opsional detail.',
        );
        LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Buatkan quotation',
            'description' => 'Deskripsi requirement task yang tidak boleh dipakai.',
            'assigned_to' => $sales->id,
            'created_by' => $sales->id,
            'status' => 'todo',
        ]);

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->getContent();

        $this->assertSame('Mobotix for Teknologi Karya Terpadu', trim($this->projectDescriptionFromHtml($html)));
        $this->assertStringNotContainsString('Requirement opsional detail.', $this->projectDescriptionFromHtml($html));
    }

    public function test_lead_without_main_project_name_leaves_project_description_empty(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales, null, 'Requirement opsional saja.');

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->getContent();

        $this->assertSame('', trim($this->projectDescriptionFromHtml($html)));
    }

    public function test_inside_sales_request_task_uses_main_lead_column_and_not_task_requirement(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->makeLead(
            $sales,
            'Mobotix for Teknologi Karya Terpadu',
            'Requirement opsional detail.',
        );
        $task = LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Request quotation CCTV',
            'description' => 'Requirement mentah task Inside Sales.',
            'opportunity_type' => 'project',
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'waiting_inside_sales',
        ]);

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create', $task))
            ->assertOk()
            ->getContent();

        $this->assertSame('Mobotix for Teknologi Karya Terpadu', trim($this->projectDescriptionFromHtml($html)));
        $this->assertStringNotContainsString('Requirement mentah task Inside Sales.', $this->projectDescriptionFromHtml($html));

        $lead->update(['kebutuhan' => null]);
        $html = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create', $task))
            ->assertOk()
            ->getContent();

        $this->assertSame('', trim($this->projectDescriptionFromHtml($html)));
    }

    public function test_retail_form_customer_json_includes_project_description_field(): void
    {
        $inside = $this->userWithRole('inside-sales');
        Customer::create([
            'name' => 'PT Retail Project Description',
            'pt_group' => 'NTI',
        ]);

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('"project_description":', $html);
    }
}
