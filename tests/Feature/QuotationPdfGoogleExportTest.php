<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Proposal;
use App\Models\User;
use App\Services\GoogleSheetsService;
use App\Services\QuotationPdfService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class QuotationPdfGoogleExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
        Storage::fake('public');
    }

    private function sales(string $name = 'Adi Santosa', string $pt = 'NTI'): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'phone' => '+62 812-3456-7890',
            'signature_path' => 'signatures/ttd.png',
        ]);
        $user->assignRole('sales');

        return $user;
    }

    private function proposal(User $sales, string $pt = 'NTI'): Proposal
    {
        $customer = Customer::create([
            'name' => 'PT Elang Sukses',
            'pt_group' => $pt,
        ]);

        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => $pt,
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
        ]);

        FollowUp::create([
            'customer_id' => $customer->id,
            'lead_id' => $lead->id,
            'description' => 'Follow up awal.',
            'type' => 'note',
            'created_by' => $sales->id,
        ]);

        $proposal = Proposal::create([
            'lead_id' => $lead->id,
            'sales_owner_id' => $sales->id,
            'created_by' => $sales->id,
            'proposal_number' => '001/'.$pt.'-AS/2026',
            'sequence_number' => 1,
            'company_code' => $pt,
            'quotation_year' => 2026,
            'proposal_date' => now()->toDateString(),
            'customer' => $customer->name,
            'contact_name' => 'Budi',
            'contact_email' => 'budi@example.test',
            'contact_phone' => '+62 811-0000-1111',
            'project_description' => 'Proyek CCTV',
            'letterhead_pt' => $pt,
            'notes' => 'CATATAN PELANGGAN TIDAK BOLEH TAMPIL',
            'tax_rate' => 11,
            'status' => 'draft',
            'google_sheet_tab_name' => '001 - APC - PT Elang Sukses',
            'google_sheet_synced_at' => now(),
            'custom_file_name' => '001 - APC - PT Elang Sukses',
        ]);

        $proposal->items()->create([
            'description' => 'APC',
            'option_group' => 'Opsi 1',
            'quantity' => 1,
            'unit' => 'unit',
            'unit_price' => 5000000,
        ]);
        $proposal->recalculate();

        return $proposal->fresh();
    }

    public function test_generate_uses_google_drive_export_for_synced_tab(): void
    {
        $sales = $this->sales();
        $proposal = $this->proposal($sales);
        $exported = "%PDF-1.7\nGOOGLE-SHEETS-EXPORT";

        $this->mock(GoogleSheetsService::class, function ($mock) use ($proposal, $exported) {
            $mock->shouldReceive('exportQuotationPdf')
                ->once()
                ->with(Mockery::on(fn ($p) => (int) $p->id === (int) $proposal->id))
                ->andReturn($exported);
        });

        $path = app(QuotationPdfService::class)->generate($proposal);

        $this->assertSame($exported, Storage::disk('private')->get($path));
        $this->assertSame($path, $proposal->fresh()->pdf_path);
    }

    public function test_preview_streams_google_exported_pdf_inline(): void
    {
        $sales = $this->sales();
        $proposal = $this->proposal($sales);
        $exported = "%PDF-1.7\nPREVIEW-FROM-GOOGLE";

        $this->mock(GoogleSheetsService::class, function ($mock) use ($exported) {
            $mock->shouldReceive('exportQuotationPdf')->once()->andReturn($exported);
        });

        $response = $this->actingAs($sales)->get(route('sales.proposals.preview', $proposal));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame($exported, $response->getContent());
    }

    public function test_fallback_blade_has_base64_signature_bold_name_phone_and_no_notes(): void
    {
        Storage::disk('public')->put(
            'signatures/ttd.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Z8ZkAAAAASUVORK5CYII=')
        );

        $sales = $this->sales();
        $proposal = $this->proposal($sales);

        $this->mock(GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('exportQuotationPdf')->andThrow(new RuntimeException('Google export offline'));
        });

        $path = app(QuotationPdfService::class)->generate($proposal);
        $this->assertStringStartsWith('%PDF', Storage::disk('private')->get($path));

        $response = $this->actingAs($sales)->get(route('sales.proposals.preview', $proposal));
        $html = $response->assertOk()->getContent();

        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('font-family: "Liberation Sans", Arial', $html);
        $this->assertStringContainsString('class="line">Adi Santosa</div>', $html);
        $this->assertStringContainsString('+62 812-3456-7890', $html);
        $this->assertStringNotContainsString('CATATAN PELANGGAN TIDAK BOLEH TAMPIL', $html);
        $this->assertStringNotContainsString('Notes:', $html);
    }
}
