<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCreateAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithRoles(string $name, array $roles): User
    {
        $user = User::factory()->create(['name' => $name]);
        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function makeCustomer(string $pt = 'NTI'): Customer
    {
        return Customer::create(['name' => 'PT Proyek ' . uniqid(), 'pt_group' => $pt]);
    }

    private function makeLead(Customer $customer, ?User $sales = null): Lead
    {
        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'warm',
            'assigned_to' => $sales?->id,
        ]);
    }

    private function makeProposal(Lead $lead, array $overrides = []): Proposal
    {
        $proposal = Proposal::create(array_merge([
            'lead_id' => $lead->id,
            'proposal_number' => 'Q/2026/12/' . uniqid(),
            'created_by' => $lead->assigned_to,
            'proposal_date' => now()->toDateString(),
            'customer' => $lead->customer->name,
            'status' => 'accepted',
        ], $overrides));

        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'IP Camera',
            'quantity' => 2,
            'unit' => 'unit',
            'unit_price' => 1000000,
            'discount' => 0,
            'subtotal' => 2000000,
        ]);
        $proposal->recalculate();

        return $proposal;
    }

    private function verifiedProposal(Lead $lead): Proposal
    {
        return $this->makeProposal($lead, [
            'po_document_path' => 'proposals/po.pdf',
            'po_number' => 'PO-CUST-1',
            'po_date' => now()->toDateString(),
            'payment_scheme' => 'dp',
            'dp_percent' => 30,
            'delivery_deadline' => now()->addDays(10)->toDateString(),
            'po_verified_at' => now(),
            'po_verified_by' => $lead->assigned_to,
        ]);
    }

    private function payload(Lead $lead, array $overrides = []): array
    {
        $workType = WorkType::create(['name' => 'Instalasi ' . uniqid()]);

        return array_merge([
            'lead_id' => $lead->id,
            'project_name' => 'Project Baru',
            'work_type_id' => $workType->id,
        ], $overrides);
    }

    public function test_customer_detail_punya_pintu_add_project_yang_tetap_lewat_lead(): void
    {
        $sales = $this->userWithRoles('Sales', ['sales', 'sales-nti']);
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $mgmt = $this->userWithRoles('Management', ['management']);
        $customer = $this->makeCustomer('NTI');
        $this->makeLead($customer, $sales);

        foreach ([$sales, $leadEngineer] as $user) {
            $this->actingAs($user)
                ->get(route('customers.show', $customer))
                ->assertOk()
                ->assertSee(route('projects.create', ['customer_id' => $customer->id]), false);
        }

        $this->actingAs($mgmt)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertDontSee(route('projects.create', ['customer_id' => $customer->id]), false);
    }

    public function test_add_project_dari_customer_hanya_menampilkan_lead_customer_itu(): void
    {
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $customerA = $this->makeCustomer('NTI');
        $customerB = $this->makeCustomer('NTI');
        $leadA = $this->makeLead($customerA);
        $leadB = $this->makeLead($customerB);

        $html = $this->actingAs($leadEngineer)
            ->get(route('projects.create', ['customer_id' => $customerA->id]))
            ->assertOk()
            ->assertSee($customerA->name)
            ->getContent();

        $this->assertStringContainsString($customerA->name, $html);
        $this->assertStringNotContainsString($customerB->name, $html);

        $ids = array_keys($this->actingAs($leadEngineer)
            ->get(route('projects.create', ['customer_id' => $customerA->id]))
            ->viewData('leadOptions'));

        $this->assertContains($leadA->id, $ids);
        $this->assertNotContains($leadB->id, $ids);
    }

    public function test_project_index_add_button_opens_lead_picker(): void
    {
        $sales = $this->userWithRoles('Sales', ['sales', 'sales-nti']);
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $mgmt = $this->userWithRoles('Management', ['management']);
        $tech = $this->userWithRoles('Teknisi', ['technician']);

        foreach ([$sales, $leadEngineer] as $user) {
            $this->actingAs($user)
                ->get(route('projects.index'))
                ->assertOk()
                ->assertSee(route('projects.create'), false)
                ->assertDontSee(route('customers.index', ['pick' => 'project']), false);
        }

        foreach ([$mgmt, $tech] as $user) {
            $this->actingAs($user)
                ->get(route('projects.index'))
                ->assertOk()
                ->assertDontSee(route('projects.create'), false);
        }
    }

    public function test_management_teknisi_dan_marketing_tidak_bisa_tambah_project(): void
    {
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer);

        foreach ([
            ['Management', 'management'],
            ['Teknisi', 'technician'],
            ['Marketing', 'marketing'],
        ] as [$name, $role]) {
            $user = $this->userWithRoles($name, [$role]);

            $this->actingAs($user)
                ->get(route('projects.create', ['lead_id' => $lead->id]))
                ->assertForbidden();
            $this->actingAs($user)
                ->post(route('projects.store'), $this->payload($lead))
                ->assertForbidden();
        }

        $this->assertSame(0, Project::count());
    }

    public function test_sales_bisa_membuat_project_dari_lead_setelah_po_verified(): void
    {
        $sales = $this->userWithRoles('Sales', ['sales', 'sales-nti']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer, $sales);
        $this->verifiedProposal($lead);

        $this->actingAs($sales)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect();

        $project = Project::where('lead_id', $lead->id)->firstOrFail();
        $this->assertSame((int) $customer->id, (int) $project->customer_id);
        $this->assertSame((int) $sales->id, (int) $project->sales_user_id);
        $this->assertSame('won', $lead->fresh()->status);
    }

    public function test_sales_tidak_bisa_membuat_project_sebelum_po_verified(): void
    {
        $sales = $this->userWithRoles('Sales', ['sales', 'sales-nti']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer, $sales);
        $this->makeProposal($lead);

        $this->actingAs($sales)
            ->get(route('projects.create', ['lead_id' => $lead->id]))
            ->assertRedirect(route('sales.proposals.show', $lead->proposals()->latest('id')->first()))
            ->assertSessionHas('error');

        $this->actingAs($sales)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect()
            ->assertSessionHasErrors('lead_id');

        $this->assertSame(0, Project::count());
    }

    public function test_sales_tidak_bisa_membuat_project_untuk_lead_sales_lain(): void
    {
        $sales = $this->userWithRoles('Sales', ['sales', 'sales-nti']);
        $other = $this->userWithRoles('Sales Lain', ['sales', 'sales-nti']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer, $other);
        $this->verifiedProposal($lead);

        $this->actingAs($sales)
            ->get(route('projects.create', ['lead_id' => $lead->id]))
            ->assertForbidden();
        $this->actingAs($sales)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertForbidden();

        $this->assertSame(0, Project::count());
    }

    public function test_lead_engineer_bisa_membuat_draft_project_tanpa_po(): void
    {
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer);

        $this->actingAs($leadEngineer)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect();

        $this->assertDatabaseHas('projects', [
            'lead_id' => $lead->id,
            'customer_id' => $customer->id,
        ]);
    }

    public function test_satu_lead_hanya_satu_project(): void
    {
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer);

        $this->actingAs($leadEngineer)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect();

        // Percobaan kedua diarahkan ke project yang sudah ada.
        $this->actingAs($leadEngineer)
            ->get(route('projects.create', ['lead_id' => $lead->id]))
            ->assertRedirect(route('projects.show', Project::where('lead_id', $lead->id)->firstOrFail()));

        $this->actingAs($leadEngineer)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect();

        $this->assertSame(1, Project::where('lead_id', $lead->id)->count());
    }

    public function test_project_di_trash_tidak_bisa_dibuat_ulang(): void
    {
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer);

        $this->actingAs($leadEngineer)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect();

        Project::where('lead_id', $lead->id)->firstOrFail()->delete();

        $this->actingAs($leadEngineer)
            ->get(route('projects.create', ['lead_id' => $lead->id]))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('error');

        $this->actingAs($leadEngineer)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect()
            ->assertSessionHasErrors('lead_id');

        $this->assertSame(1, Project::withTrashed()->where('lead_id', $lead->id)->count());
    }

    public function test_sales_convert_quotation_menempel_ke_draft_lead_engineer(): void
    {
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $sales = $this->userWithRoles('Sales', ['sales', 'sales-nti']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer, $sales);

        $this->actingAs($leadEngineer)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect();

        $draft = Project::where('lead_id', $lead->id)->firstOrFail();
        $proposal = $this->verifiedProposal($lead);

        $workType = WorkType::create(['name' => 'Instalasi ' . uniqid()]);
        $this->actingAs($sales)
            ->post(route('sales.proposals.convert', $proposal), [
                'work_type_id' => $workType->id,
            ])
            ->assertRedirect();

        $this->assertSame(1, Project::where('lead_id', $lead->id)->count());

        $draft->refresh();
        $this->assertSame((int) $proposal->id, (int) $draft->proposal_id);
        $this->assertSame('won', $lead->fresh()->status);
    }

    public function test_sales_tidak_bisa_edit_atau_hapus_project(): void
    {
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $sales = $this->userWithRoles('Sales', ['sales', 'sales-nti']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer, $sales);

        $this->actingAs($leadEngineer)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect();
        $project = Project::where('lead_id', $lead->id)->firstOrFail();

        $this->actingAs($sales);
        $this->get(route('projects.edit', $project))->assertForbidden();
        $this->put(route('projects.update', $project), [
            'project_name' => 'Project Diubah',
            'work_type_id' => $project->work_type_id,
        ])->assertForbidden();
        $this->delete(route('projects.destroy', $project))->assertForbidden();
        $this->assertNotNull($project->fresh());
    }

    public function test_marketing_tidak_bisa_edit_atau_hapus_project(): void
    {
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $mkt = $this->userWithRoles('Marketing', ['marketing']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer);

        $this->actingAs($leadEngineer)
            ->post(route('projects.store'), $this->payload($lead))
            ->assertRedirect();
        $project = Project::where('lead_id', $lead->id)->firstOrFail();

        $this->actingAs($mkt);
        $this->get(route('projects.edit', $project))->assertForbidden();
        $this->put(route('projects.update', $project), [
            'project_name' => 'Coba Ubah',
            'work_type_id' => $project->work_type_id,
        ])->assertForbidden();
        $this->delete(route('projects.destroy', $project))->assertForbidden();
    }

    public function test_lead_lost_tidak_bisa_dibuatkan_project_lewat_post_langsung(): void
    {
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $sales = $this->userWithRoles('Sales', ['sales', 'sales-nti']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer, $sales);
        $lead->update(['status' => 'lost']);
        $this->verifiedProposal($lead);

        foreach ([$leadEngineer, $sales] as $actor) {
            $this->actingAs($actor)
                ->post(route('projects.store'), $this->payload($lead))
                ->assertRedirect()
                ->assertSessionHasErrors('lead_id');
        }

        $this->assertSame(0, Project::withTrashed()->where('lead_id', $lead->id)->count());
    }

    public function test_lead_lost_created_via_service_ditolak(): void
    {
        $leadEngineer = $this->userWithRoles('Lead Engineer', ['lead-technician']);
        $customer = $this->makeCustomer('NTI');
        $lead = $this->makeLead($customer);
        $lead->update(['status' => 'lost']);
        $workType = WorkType::create(['name' => 'Instalasi ' . uniqid()]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        try {
            app(\App\Services\Project\ProjectCreationService::class)->createFromLead($lead, $leadEngineer, [
                'project_name' => 'Project Dari Lost',
                'work_type_id' => $workType->id,
            ]);
        } finally {
            $this->assertSame(0, Project::withTrashed()->where('lead_id', $lead->id)->count());
        }
    }
}
