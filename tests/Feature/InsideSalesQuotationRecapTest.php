<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InsideSalesQuotationRecapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function task(User $sales, User $inside): LeadTask
    {
        $customer = Customer::create([
            'name' => 'PT Recap '.uniqid(),
            'pt_group' => 'NTI',
            'status' => 'lead',
        ]);

        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'end_user',
            'opportunity_type' => 'project',
            'status' => 'cool',
            'assigned_to' => $sales->id,
            'kebutuhan' => 'Butuh CCTV',
            'need_type' => 'cctv',
            'incoming_date' => today()->toDateString(),
        ]);

        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Buat quotation rekap',
            'opportunity_type' => 'project',
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'waiting_inside_sales',
        ]);
    }

    private function proposal(LeadTask $task, User $sales, string $number, string $status, float $total, string $pt, bool $retail = false): Proposal
    {
        return Proposal::create([
            'lead_id' => $task->lead_id,
            'lead_task_id' => $task->id,
            'is_latest' => true,
            'proposal_number' => $number,
            'company_code' => $pt,
            'letterhead_pt' => $pt,
            'revision_number' => 0,
            'created_by' => $sales->id,
            'sales_owner_id' => $sales->id,
            'proposal_date' => today(),
            'customer' => $task->lead->customer->name,
            'grand_total' => $total,
            'is_retail' => $retail,
            'status' => $status,
        ]);
    }

    public function test_recap_summary_and_rows_follow_active_filters(): void
    {
        $sales = $this->userWithRole('sales', ['name' => 'Arya']);
        $inside = $this->userWithRole('inside-sales', ['name' => 'Aldy']);

        $draftTask = $this->task($sales, $inside);
        $this->proposal($draftTask, $sales, '001/NTI-AS/2026', 'draft', 10000000, 'NTI', true);

        $wonTask = $this->task($sales, $inside);
        $this->proposal($wonTask, $sales, '002/MGK-AS/2026', 'accepted', 20000000, 'MGK');

        $lostTask = $this->task($sales, $inside);
        $this->proposal($lostTask, $sales, '003/NTI-AS/2026', 'rejected', 5000000, 'NTI');

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.index'))
            ->assertOk()
            ->assertSee(__('Quotation List & Rekap'))
            ->assertSee(__('Total Quotation'))
            ->assertSee(__('Total Nominal'))
            ->assertSee(__('Draft / Sent'))
            ->assertSee(__('Won / Jadi PO'))
            ->assertSee(__('Lost / Tidak Jadi PO'))
            ->assertSee(__('Export Excel'))
            ->assertSee(__('Preview'))
            ->assertSee(__('Download PDF'))
            ->assertSee(__('Buat Revisi'))
            ->assertSee(__('Duplikat'))
            ->assertViewHas('recap', fn (array $recap) => $recap['total_count'] === 3
                && (float) $recap['total_value'] === 35000000.0
                && $recap['draft_sent_count'] === 1
                && (float) $recap['draft_sent_value'] === 10000000.0
                && $recap['won_count'] === 1
                && (float) $recap['won_value'] === 20000000.0
                && $recap['lost_count'] === 1
                && (float) $recap['lost_value'] === 5000000.0);

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.index', ['company_code' => 'MGK']))
            ->assertOk()
            ->assertSee('002/MGK-AS/2026')
            ->assertDontSee('001/NTI-AS/2026')
            ->assertViewHas('recap', fn (array $recap) => $recap['total_count'] === 1
                && $recap['won_count'] === 1
                && (float) $recap['total_value'] === 20000000.0);

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.index', ['category' => 'retail']))
            ->assertOk()
            ->assertSee('001/NTI-AS/2026')
            ->assertDontSee('002/MGK-AS/2026')
            ->assertViewHas('recap', fn (array $recap) => $recap['total_count'] === 1
                && $recap['draft_sent_count'] === 1);

        $this->actingAs($inside)
            ->get(route('inside-sales.quotations.index', [
                'date_from' => today()->toDateString(),
                'date_to' => today()->toDateString(),
                'month' => today()->format('Y-m'),
                'sales_owner' => $sales->id,
            ]))
            ->assertOk()
            ->assertViewHas('recap', fn (array $recap) => $recap['total_count'] === 3);
    }

    public function test_export_excel_downloads_with_active_filters(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');

        $this->proposal($this->task($sales, $inside), $sales, '001/NTI-AS/2026', 'draft', 10000000, 'NTI');
        $this->proposal($this->task($sales, $inside), $sales, '002/MGK-AS/2026', 'accepted', 20000000, 'MGK');

        $this->assertTrue(Route::has('inside-sales.quotations.export-excel'));
        $this->assertSame(
            '/inside-sales/quotations/export-excel',
            parse_url(route('inside-sales.quotations.export-excel'), PHP_URL_PATH)
        );

        $response = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.export-excel', [
                'date_from' => today()->toDateString(),
                'date_to' => today()->toDateString(),
                'month' => today()->format('Y-m'),
                'company_code' => 'MGK',
                'sales_owner_id' => $sales->id,
                'category' => 'project',
                'status' => 'accepted',
                'search' => '002/MGK',
            ]));

        $response->assertOk();
        $this->assertStringContainsString(
            'quotation-recap-',
            (string) $response->headers->get('content-disposition')
        );
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );
    }

    public function test_sales_user_without_inside_permission_cannot_export(): void
    {
        $sales = $this->userWithRole('sales');

        $this->actingAs($sales)
            ->get(route('inside-sales.quotations.export-excel'))
            ->assertForbidden();
    }
}
