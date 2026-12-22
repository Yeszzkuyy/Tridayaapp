<?php

namespace Tests\Feature;

use App\Mail\QuotationMail;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Proposal;
use App\Models\User;
use App\Services\QuotationPdfService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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

        $this->assertStringContainsString('Dear Bapak/Ibu Budi,', $body);
        $this->assertStringContainsString($proposal->proposal_number, $body);
        $this->assertStringContainsString('untuk PT Contoh WANI.', $body);
        $this->assertStringContainsString('Ringkasan Penawaran:', $body);
        $this->assertStringContainsString('- Tanggal: ', $body);
        $this->assertStringContainsString('- Berlaku hingga: ', $body);
        $this->assertStringContainsString('- Jumlah Item: 0 item', $body);
        $this->assertStringContainsString('- Grand Total: Rp 1.110.000', $body);
        $this->assertStringContainsString('- Payment: 50% DP, 50% before delivery', $body);
        $this->assertStringContainsString('- Delivery: 3-5 Days', $body);
        $this->assertStringContainsString('- Warranty: -', $body);
        $this->assertStringContainsString('Dokumen penawaran lengkap terlampir dalam format PDF', $body);
        $this->assertStringContainsString("Best regards,\nAdi Santosa\nPT Wiskira Adinata Indonesia", $body);
    }

    public function test_draft_quotation_can_send_email_with_local_pdf_fallback(): void
    {
        Mail::fake();
        Storage::fake('private');

        $sales = $this->salesUser('Adi Santosa');
        $sales->update(['email' => 'adi@tridayaapp.com', 'phone' => '0812-1111-2222']);
        $lead = $this->makeLead($sales, 'NTI');
        $proposal = $this->makeProposal($lead, [
            'status' => 'draft',
            'letterhead_pt' => 'NTI',
            'revision_number' => 1,
            'proposal_number' => '002/NTI/AS/2026',
            'delivery_terms' => '3-5 Days',
            'warranty_terms' => '1 Year',
        ]);
        $proposal->items()->create([
            'description' => 'Access Point',
            'quantity' => 1,
            'unit' => 'UNIT',
            'unit_price' => 1000000,
        ]);
        $proposal->recalculate();

        $this->actingAs($sales)
            ->post(route('sales.proposals.send-email', $proposal), [
                'email' => 'budi@example.test',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(QuotationMail::class, function (QuotationMail $mail) use ($proposal) {
            return $mail->hasTo('budi@example.test')
                && str_contains($mail->mailSubject, '002/NTI/AS/2026 R1')
                && str_contains($mail->mailBody, 'Dear Bapak/Ibu Budi,')
                && str_contains($mail->mailBody, '- Warranty: 1 Year')
                && count($mail->attachments()) === 1
                && Storage::disk('private')->exists($mail->pdfPath)
                && str_starts_with(Storage::disk('private')->get($mail->pdfPath), '%PDF');
        });

        $this->assertSame('sent', $proposal->fresh()->status);
        $this->assertSame('email', $proposal->fresh()->sent_channel);
    }

    public function test_email_draft_uses_customer_pic_email_when_proposal_contact_email_empty(): void
    {
        $sales = $this->salesUser();
        $lead = $this->makeLead($sales);
        $lead->customer->contacts()->create([
            'name' => 'Ibu Sari',
            'email' => 'sari.pic@example.test',
            'is_primary' => true,
        ]);
        $proposal = $this->makeProposal($lead, [
            'contact_email' => null,
            'contact_name' => null,
        ]);

        $response = $this->actingAs($sales)
            ->getJson(route('sales.proposals.email-draft', $proposal))
            ->assertOk()
            ->assertJsonPath('to', 'sari.pic@example.test');

        $this->assertStringContainsString('Dear Bapak/Ibu Ibu Sari,', $response->json('body'));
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
