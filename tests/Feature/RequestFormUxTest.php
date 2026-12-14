<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\EstimatorRequest;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UX form Request: lead dicari (bukan dropdown native), harga estimator
 * dicari dan hanya milik sendiri, serta pembatalan request lewat tombol +
 * dialog konfirmasi, bukan kartu besar di atas halaman.
 */
class RequestFormUxTest extends TestCase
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

    private function leadFor(User $sales, string $customerName): Lead
    {
        $customer = Customer::create(['name' => $customerName]);

        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'warm',
            'assigned_to' => $sales->id,
            'incoming_date' => now()->toDateString(),
        ]);
    }

    private function completedEstimator(User $sales, Lead $lead, string $itemDescription): EstimatorRequest
    {
        $estimator = EstimatorRequest::create([
            'customer_id' => $lead->customer_id,
            'lead_id' => $lead->id,
            'requested_by' => $sales->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        $estimator->items()->create([
            'description' => $itemDescription,
            'quantity' => 1,
            'unit' => 'pcs',
            'price' => 1000000,
            'status' => 'answered',
        ]);

        return $estimator;
    }

    public function test_lead_field_is_searchable_and_only_lists_own_leads(): void
    {
        $sales = $this->userWithRole('sales');
        $otherSales = $this->userWithRole('sales');

        $this->leadFor($sales, 'PT Lead Sendiri');
        $this->leadFor($otherSales, 'PT Lead Sales Lain');

        $html = $this->actingAs($sales)
            ->get(route('lead-tasks.create'))
            ->assertOk()
            ->assertSee('placeholder="'.__('Search customer or project...').'"', false)
            ->getContent();

        $this->assertStringContainsString('PT Lead Sendiri', $html);
        $this->assertStringNotContainsString('PT Lead Sales Lain', $html);
        $this->assertStringNotContainsString('<select name="lead_id"', $html);
        $this->assertStringContainsString('name="lead_id"', $html);
    }

    public function test_estimator_choices_are_searchable_and_limited_to_own_requests(): void
    {
        $sales = $this->userWithRole('sales');
        $otherSales = $this->userWithRole('sales');

        $own = $this->completedEstimator($sales, $this->leadFor($sales, 'PT Estimator Sendiri'), 'Kamera Sendiri');
        $other = $this->completedEstimator($otherSales, $this->leadFor($otherSales, 'PT Estimator Lain'), 'Kamera Sales Lain');

        $html = $this->actingAs($sales)
            ->get(route('lead-tasks.create'))
            ->assertOk()
            ->assertSee('placeholder="'.__('Search estimator request or customer...').'"', false)
            ->getContent();

        $this->assertStringContainsString('Kamera Sendiri', $html);
        $this->assertStringNotContainsString('Kamera Sales Lain', $html);
        $this->assertStringContainsString('name="estimator_request_id"', $html);
        $this->assertStringContainsString('No estimator price', $html);
        $this->assertStringNotContainsString('value="'.$other->id.'"', $html);
        $this->assertStringContainsString('#'.$own->id, $html);
    }

    public function test_opportunity_labels_use_normal_case(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->leadFor($sales, 'PT Label Normal');

        $this->actingAs($sales)
            ->get(route('lead-tasks.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->assertSee('Project')
            ->assertDontSee('PROJEK');
    }

    public function test_cancel_request_uses_button_and_modal_instead_of_top_card(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->leadFor($sales, 'PT Batal Modal');

        $task = LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Buatkan quotation batal',
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'in_progress',
        ]);

        $html = $this->actingAs($sales)
            ->get(route('lead-tasks.show', $task))
            ->assertOk()
            ->getContent();

        // Kartu lama di atas halaman sudah tidak ada; diganti tombol + panel
        // yang hanya muncul setelah tombol diklik.
        $this->assertStringNotContainsString('id="cancel-request"', $html);
        $this->assertStringContainsString(__('Cancel Request'), $html);
        $this->assertStringContainsString('cancelOpen = ! cancelOpen', $html);
        $this->assertStringContainsString('id="cancel-request-panel"', $html);
        $this->assertStringContainsString('x-show="cancelOpen"', $html);
        $this->assertStringContainsString('placeholder="Cancel"', $html);
    }

    public function test_sales_can_still_cancel_request_through_modal_form(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $lead = $this->leadFor($sales, 'PT Batal Jalan');

        $task = LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Buatkan quotation batal jalan',
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($sales)
            ->post(route('lead-tasks.cancel', $task), ['reason' => 'Cancel'])
            ->assertRedirect(route('sales.requests.index', ['tab' => 'inside-sales']));

        $this->assertSame('cancelled', $task->fresh()->status);
    }
}
