<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Proposal;
use App\Models\User;
use App\Services\QuotationPdfService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationEmailDraftTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function salesUser(string $name = 'Adi Santosa'): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole('sales');

        return $user;
    }

    private function makeLead(User $sales, string $pt = 'WANI'): Lead
    {
        $customer = Customer::create([
            'name' => 'PT Contoh '.$pt,
            'pt_group' => $pt,
            'email' => 'customer@example.test',
        ]);

        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => $pt,
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
        ]);
    }

    private function makeProposal(Lead $lead, array $overrides = []): Proposal
    {
        return Proposal::create([
            'lead_id' => $lead->id,
            'proposal_number' => $lead->pt_group.'/001/AS/'.now()->year,
            'created_by' => $lead->assigned_to,
            'proposal_date' => now()->toDateString(),
            'valid_until' => now()->addDays(7)->toDateString(),
            'customer' => $lead->customer->name,
            'contact_name' => 'Budi',
            'contact_email' => 'budi@example.test',
            'letterhead_pt' => $lead->pt_group,
            'subtotal' => 1000000,
            'tax' => 110000,
            'grand_total' => 1110000,
            'payment_terms_text' => '50% DP, 50% before delivery',
            'status' => 'ready',
            ...$overrides,
        ]);
    }

    public function test_owner_receives_email_draft_with_quotation_summary(): void
    {
        $sales = $this->salesUser();
        $lead = $this->makeLead($sales);
        $proposal = $this->makeProposal($lead);

        $response = $this->actingAs($sales)
            ->getJson(route('sales.proposals.email-draft', $proposal));

        $response->assertOk()
            ->assertJsonPath('to', 'budi@example.test')
            ->assertJsonPath('has_pdf', false);

        $body = $response->json('body');

        $this->assertStringContainsString($proposal->proposal_number, $body);
        $this->assertStringContainsString('Rp 1.110.000', $body);
        $this->assertStringContainsString('50% DP, 50% before delivery', $body);
        $this->assertStringContainsString('Adi Santosa', $body);
        $this->assertStringContainsString('PT Wiskira Adinata Indonesia', $body);
        $this->assertStringContainsString('7571118860', $body);
    }

    public function test_other_sales_cannot_open_the_email_draft(): void
    {
        $sales = $this->salesUser();
        $lead = $this->makeLead($sales);
        $proposal = $this->makeProposal($lead);

        $this->actingAs($this->salesUser('Sales Lain'))
            ->getJson(route('sales.proposals.email-draft', $proposal))
            ->assertForbidden();
    }

    public function test_pdf_signature_uses_the_sales_owner(): void
    {
        $sales = $this->salesUser();
        $lead = $this->makeLead($sales);
        $proposal = $this->makeProposal($lead);

        $html = view('sales.proposals.pdf', [
            'proposal' => $proposal->load('items'),
            'company' => config('companies.WANI'),
            'salesSigner' => ['name' => 'Adi Santosa', 'title' => 'Sales'],
        ])->render();

        $this->assertStringContainsString('Adi Santosa', $html);
        $this->assertStringContainsString('Sincerely,', $html);
        $this->assertStringContainsString('Approved by,', $html);
        $this->assertStringContainsString('Adelina Felisia', $html);
    }

    public function test_pdf_without_company_signatory_uses_only_the_sales_signature(): void
    {
        $sales = $this->salesUser();
        $lead = $this->makeLead($sales, 'MGK');
        $proposal = $this->makeProposal($lead);

        $html = view('sales.proposals.pdf', [
            'proposal' => $proposal->load('items'),
            'company' => config('companies.MGK'),
            'salesSigner' => ['name' => 'Adi Santosa', 'title' => 'Sales'],
        ])->render();

        $this->assertStringContainsString('Adi Santosa', $html);
        $this->assertStringContainsString('Sincerely,', $html);
        $this->assertStringNotContainsString('Approved by,', $html);
    }

    public function test_pdf_generation_attaches_the_sales_signature(): void
    {
        Storage::fake('private');

        $sales = $this->salesUser();
        $lead = $this->makeLead($sales);
        $proposal = $this->makeProposal($lead);

        app(QuotationPdfService::class)->generate($proposal);

        $proposal->refresh();

        $this->assertNotNull($proposal->pdf_path);
        Storage::disk('private')->assertExists($proposal->pdf_path);
    }

    public function test_show_page_exposes_the_draft_email_modal(): void
    {
        $sales = $this->salesUser();
        $lead = $this->makeLead($sales);
        $proposal = $this->makeProposal($lead);

        $this->actingAs($sales)
            ->get(route('sales.proposals.show', $proposal))
            ->assertOk()
            ->assertSee('Draft Email')
            ->assertSee('quotation-email-draft', false);
    }
}
