<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\GoogleCredential;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Poc;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use App\Models\WorkType;
use App\Services\AdminService;
use App\Services\GoogleCalendarService;
use Database\Seeders\CompanyUserSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Regression tests for the confirmed findings of the 3dyapp security audit.
 * Each test names the fingerprint it protects.
 */
class SecurityHardeningAuditTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(string ...$roles): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($roles);

        return $user;
    }

    private function seeded(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function customerWithLead(User $owner, string $pt = 'NTI'): array
    {
        $customer = Customer::create(['name' => 'PT Uji '.uniqid(), 'pt_group' => $pt]);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => $pt,
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $owner->id,
        ]);

        return [$customer, $lead];
    }

    /** sales/activity-detail-missing-object-authz */
    public function test_poc_and_follow_up_detail_reject_non_owner(): void
    {
        $this->seeded();
        $owner = $this->userWith('sales');
        $other = $this->userWith('sales');
        [$customer, $lead] = $this->customerWithLead($owner);

        $poc = Poc::create([
            'customer_id' => $customer->id,
            'lead_id' => $lead->id,
            'type' => Poc::TYPES[0],
            'status' => Poc::STATUSES[0],
            'result_notes' => 'RAHASIA-POC',
            'created_by' => $owner->id,
        ]);

        $followUp = FollowUp::create([
            'customer_id' => $customer->id,
            'lead_id' => $lead->id,
            'description' => 'RAHASIA-FU',
            'type' => 'call',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($other)->get(route('sales.pocs.show', $poc))->assertForbidden();
        $this->actingAs($other)->get(route('sales.pocs.edit', $poc))->assertForbidden();
        $this->actingAs($other)->get(route('sales.follow-ups.show', $followUp))->assertForbidden();
        $this->actingAs($other)->get(route('sales.follow-ups.edit', $followUp))->assertForbidden();

        $this->actingAs($owner)->get(route('sales.pocs.show', $poc))->assertOk();
        $this->actingAs($owner)->get(route('sales.follow-ups.show', $followUp))->assertOk();
    }

    /** sales/lists/own-lead-scope-hasrole-sales */
    public function test_sales_pt_only_user_gets_own_lead_scope(): void
    {
        $this->seeded();
        $owner = $this->userWith('sales', 'sales-nti');
        $attacker = $this->userWith('sales-mgk');
        [$customer, $lead] = $this->customerWithLead($owner);

        FollowUp::create([
            'customer_id' => $customer->id,
            'lead_id' => $lead->id,
            'description' => 'MARKER-FU-NTI',
            'type' => 'call',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($attacker)->get(route('sales.follow-ups.index'))
            ->assertOk()->assertDontSee('MARKER-FU-NTI');
    }

    /** app/Http/Controllers/LeadController.php:store:customer_mode-existing */
    public function test_lead_store_cannot_write_foreign_or_trashed_customer(): void
    {
        $this->seeded();
        $sales = $this->userWith('sales', 'sales-nti');
        $marketing = $this->userWith('marketing');
        [$customer] = $this->customerWithLead($sales);
        $customer->update(['pt_group' => 'TPS', 'contact_person' => 'PIC Asli']);

        $payload = [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'customer_contact_person' => 'PIC Disuntik',
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'kebutuhan' => 'Probe',
            'incoming_date' => now()->toDateString(),
        ];

        // Attaching a lead to an existing customer is a normal marketing flow;
        // what must not happen is a write to the customer master fields.
        $this->actingAs($marketing)->post(route('leads.store'), $payload)->assertRedirect();

        $customer->refresh();
        $this->assertSame('TPS', $customer->pt_group);
        $this->assertSame('PIC Asli', $customer->contact_person);

        // Soft-deleted customer must not be re-linked.
        $trashed = Customer::create(['name' => 'PT Trashed '.uniqid()]);
        $trashed->delete();
        $payload['customer_id'] = $trashed->id;

        $this->actingAs($marketing)->post(route('leads.store'), $payload)->assertNotFound();
    }

    /** app/Http/Controllers/LeadController.php:convert:project-create-via-manage-admin */
    public function test_purchasing_cannot_convert_lead_to_project(): void
    {
        $this->seeded();
        $sales = $this->userWith('sales');
        $purchasing = $this->userWith('purchasing');
        [, $lead] = $this->customerWithLead($sales);
        $status = ProjectStatus::create(['name' => 'Baru']);
        $workType = WorkType::create(['name' => 'Instalasi']);

        $this->actingAs($purchasing)->patch(route('leads.convert', $lead), [
            'project_name' => 'Project Purchasing',
            'project_status_id' => $status->id,
            'work_type_id' => $workType->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('projects', ['project_name' => 'Project Purchasing']);
    }

    /** app/Http/Controllers/LeadController.php:import:omits-store-update-guards */
    public function test_lead_import_rejects_technician_assignee(): void
    {
        $this->seeded();
        $marketing = $this->userWith('marketing');
        $technician = $this->userWith('technician');

        $csv = "nama_perusahaan,pt,segment,sales,kebutuhan\nPT Import Uji,NTI,vendor,{$technician->name},Baris uji\n";
        $file = UploadedFile::fake()->createWithContent('leads.csv', $csv);

        $this->actingAs($marketing)->post(route('leads.import'), ['file' => $file])
            ->assertRedirect();

        $this->assertDatabaseMissing('leads', ['assigned_to' => $technician->id]);
    }

    /** customer-finance-fields-write-not-gated-by-view-customer-finance */
    public function test_sales_cannot_write_npwp_or_finance_pic(): void
    {
        $this->seeded();
        $sales = $this->userWith('sales');
        [$customer] = $this->customerWithLead($sales);
        $customer->update(['npwp' => '01.234.567.8-901.000', 'finance_pic_name' => 'Finance Asli']);

        $this->actingAs($sales)->put(route('customers.update', $customer), [
            'name' => $customer->name,
            'pt_group' => 'NTI',
            'npwp' => '99.999.999.9-999.000',
            'finance_pic_name' => 'Penyusup',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertSame('01.234.567.8-901.000', $customer->npwp);
        $this->assertSame('Finance Asli', $customer->finance_pic_name);
    }

    /** customer-doc-upload-binds-documentable-without-manage-admin-or-transaction-read-check */
    public function test_technician_cannot_bind_document_to_invoice(): void
    {
        $this->seeded();
        $tech = $this->userWith('technician');
        [$customer] = $this->customerWithLead($tech);
        $invoice = Invoice::create([
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-'.uniqid(),
            'amount' => 1000,
            'status' => 'unpaid',
            'issue_date' => now()->toDateString(),
        ]);

        Storage::fake('private');

        $this->actingAs($tech)->post(route('customer-documents.store', $customer), [
            'file' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
            'doc_type' => 'invoice',
            'transaction_id' => $invoice->id,
        ])->assertForbidden();

        $this->assertDatabaseCount('project_documents', 0);
    }

    /** app/Services/AdminService.php:createPayment:remaining-cap-toctou */
    public function test_payment_service_rechecks_remaining_balance(): void
    {
        $this->seeded();
        $admin = $this->userWith('admin');
        [$customer] = $this->customerWithLead($admin);
        $invoice = Invoice::create([
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-'.uniqid(),
            'amount' => 1000,
            'status' => 'unpaid',
            'issue_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin);
        $service = app(AdminService::class);
        $service->createPayment([
            'invoice_id' => $invoice->id,
            'amount' => 1000,
            'payment_date' => now()->toDateString(),
        ]);

        $this->expectException(ValidationException::class);
        $service->createPayment([
            'invoice_id' => $invoice->id,
            'amount' => 1000,
            'payment_date' => now()->toDateString(),
        ]);
    }

    /** app/Http/Controllers/ProposalController.php:persistItems:unit-cost-identity */
    public function test_sales_cannot_repoint_product_of_existing_quotation_item(): void
    {
        $this->seeded();
        $sales = $this->userWith('sales');
        [$customer, $lead] = $this->customerWithLead($sales);
        $expensive = Product::create([
            'sku' => 'EXP-1', 'name' => 'Switch 48 Port', 'category' => 'barang',
            'unit' => 'pcs', 'default_price' => 10000000, 'cost_price' => 9000000, 'is_active' => true,
        ]);
        $cheap = Product::create([
            'sku' => 'CHP-1', 'name' => 'Kabel', 'category' => 'barang',
            'unit' => 'pcs', 'default_price' => 10000, 'cost_price' => 1, 'is_active' => true,
        ]);

        $proposal = Proposal::create([
            'lead_id' => $lead->id,
            'proposal_number' => 'Q/'.uniqid(),
            'proposal_date' => now()->toDateString(),
            'customer' => $customer->name,
            'status' => 'draft',
            'created_by' => $sales->id,
        ]);
        $item = ProposalItem::create([
            'proposal_id' => $proposal->id,
            'product_id' => $expensive->id,
            'description' => 'Switch 48 Port',
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_price' => 10000000,
            'unit_cost' => 9000000,
            'discount' => 0,
            'subtotal' => 10000000,
        ]);
        $proposal->recalculate();

        $this->actingAs($sales)->put(route('sales.proposals.update', $proposal), [
            'proposal_date' => now()->toDateString(),
            'items' => [[
                'id' => $item->id,
                'product_id' => $cheap->id,
                'description' => 'Switch 48 Port',
                'quantity' => 1,
                'unit' => 'pcs',
                'unit_price' => 10000000,
                'discount' => 0,
            ]],
        ])->assertForbidden();

        $this->assertSame(9000000.0, (float) $item->fresh()->unit_cost);
    }

    /** routes/web.php:/admin/purchasing/reports:...:view-admin-bypasses-supplier-permissions */
    public function test_sales_cannot_open_procurement_report(): void
    {
        $this->seeded();
        $sales = $this->userWith('sales');

        $this->actingAs($sales)->get(route('admin.purchasing.reports'))->assertForbidden();
    }

    /** database/seeders/CompanyUserSeeder.php:61:hardcoded-employee-password */
    public function test_company_seeder_does_not_use_a_shared_literal_password(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(CompanyUserSeeder::class);

        $deka = User::where('email', 'deka@tridayaapp.com')->firstOrFail();

        $this->assertFalse(Hash::check('3dy@11830', $deka->password));
        $this->assertNull($deka->password_changed_at);
    }

    /** google-calendar:restoreTokens:fallback-to-latest-user-credential */
    public function test_calendar_client_does_not_lend_another_users_token(): void
    {
        $this->seeded();
        $owner = $this->userWith('lead-technician');
        $other = $this->userWith('technician');

        GoogleCredential::create([
            'user_id' => $owner->id,
            'access_token' => 'TOKEN-OWNER',
            'refresh_token' => 'REFRESH-OWNER',
            'expires_at' => now()->addHour(),
        ]);

        $service = app(GoogleCalendarService::class);

        $client = $service->clientFor($other);
        $token = $client->getAccessToken();

        $this->assertArrayNotHasKey('access_token', (array) $token);
        $this->assertFalse($service->hasOAuthConnection($other));
        $this->assertTrue($service->hasOAuthConnection($owner));
    }

    /** app/Http/Requests/Auth/LoginRequest.php:84:per-ip-only-login-throttle */
    public function test_login_throttle_cannot_be_reset_by_rotating_forwarded_for(): void
    {
        $this->seeded();
        $user = $this->userWith('sales');

        for ($i = 1; $i <= 6; $i++) {
            $response = $this->withHeaders(['X-Forwarded-For' => '203.0.113.'.$i])
                ->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many login attempts',
            (string) session('errors')?->first('email') ?? ''
        );
    }
}
