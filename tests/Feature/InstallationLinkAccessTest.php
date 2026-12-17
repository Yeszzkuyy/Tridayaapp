<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Instalasi;
use App\Models\Lead;
use App\Models\Project;
use App\Models\TechnicalRequest;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstallationLinkAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
        Storage::disk('private')->put('instalasis/reports/laporan.pdf', '%PDF-1.4 laporan instalasi');
    }

    private function userWithRoles(string ...$roles): User
    {
        $user = User::factory()->create();
        $user->assignRole($roles);

        return $user;
    }

    private function makeInstallation(User $sales, array $overrides = []): Instalasi
    {
        $customer = Customer::create(['name' => 'PT Instalasi Link', 'pt_group' => 'NTI']);
        $workType = WorkType::create(['name' => 'Instalasi']);
        $project = Project::withoutEvents(fn () => Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'sales_user_id' => $sales->id,
            'project_name' => 'Project Instalasi Link',
        ]));
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'assigned_to' => $sales->id,
            'status' => 'warm',
            'pt_group' => 'NTI',
        ]);
        $technicalRequest = TechnicalRequest::create([
            'lead_id' => $lead->id,
            'project_id' => $project->id,
            'requested_by' => $sales->id,
            'request_type' => 'installation',
            'title' => 'Instalasi Link',
            'priority' => 'normal',
            'status' => 'assigned',
        ]);

        return Instalasi::create(array_merge([
            'technical_request_id' => $technicalRequest->id,
            'project_id' => $project->id,
            'customer_id' => $customer->id,
            'sales_user_id' => $sales->id,
            'location' => 'Jakarta',
            'status' => 'completed',
            'report_file' => 'instalasis/reports/laporan.pdf',
            'report_file_name' => 'laporan.pdf',
        ], $overrides));
    }

    public function test_admin_bast_view_uses_admin_installation_routes(): void
    {
        $admin = $this->userWithRoles('admin');
        $sales = $this->userWithRoles('sales', 'sales-nti');
        $installation = $this->makeInstallation($sales);
        $project = $installation->project;

        $html = $this->actingAs($admin)
            ->get(route('admin.bast.edit', $project))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(route('admin.instalasi-bast.report', $installation), $html);
        $this->assertStringContainsString(route('admin.instalasi-bast.report.download', $installation), $html);
        $this->assertStringContainsString(route('admin.instalasi-bast.show', $installation), $html);
        $this->assertStringNotContainsString(route('teknisi.instalasis.report.view', $installation), $html);
        $this->assertStringNotContainsString(route('teknisi.instalasis.show', $installation), $html);

        $this->actingAs($admin)->get(route('admin.instalasi-bast.show', $installation))->assertOk();
        $this->actingAs($admin)->get(route('admin.instalasi-bast.report', $installation))->assertOk();
        $this->actingAs($admin)->get(route('admin.instalasi-bast.report.download', $installation))->assertOk();
    }

    public function test_sales_can_open_installation_and_report_from_technical_request(): void
    {
        $sales = $this->userWithRoles('sales', 'sales-nti');
        $installation = $this->makeInstallation($sales);

        $html = $this->actingAs($sales)
            ->get(route('sales.technical-requests.show', $installation->technicalRequest))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(route('sales.installations.show', $installation), $html);
        $this->assertStringNotContainsString(route('teknisi.instalasis.show', $installation), $html);

        $this->actingAs($sales)->get(route('sales.installations.show', $installation))->assertOk();
        $this->actingAs($sales)->get(route('sales.installations.report.view', $installation))->assertOk();
        $this->actingAs($sales)->get(route('sales.installations.report.download', $installation))->assertOk();
    }

    public function test_sales_from_other_pt_cannot_open_installation_or_report(): void
    {
        $sales = $this->userWithRoles('sales', 'sales-nti');
        $otherSales = $this->userWithRoles('sales', 'sales-mgk');
        $installation = $this->makeInstallation($sales);

        $this->actingAs($otherSales)
            ->get(route('sales.installations.show', $installation))
            ->assertForbidden();

        $this->actingAs($otherSales)
            ->get(route('sales.installations.report.view', $installation))
            ->assertForbidden();

        $this->actingAs($otherSales)
            ->get(route('sales.installations.report.download', $installation))
            ->assertForbidden();
    }
}
