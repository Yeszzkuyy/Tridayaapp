<?php

namespace Tests\Feature;

use App\Models\GoogleSheetsSetting;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\SalesQuotationMapping;
use App\Models\User;
use App\Services\GoogleSheetsService;
use App\Services\QuotationSheetSyncService;
use App\Support\QuotationSheetLayout;
use App\Support\QuotationSheetPayload;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class QuotationSheetPayloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function proposal(): Proposal
    {
        $sales = User::factory()->create(['name' => 'Irfan']);
        $proposal = Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $sales->id,
            'created_by' => $sales->id,
            'proposal_number' => '109R1/NTI-IM/2026',
            'proposal_date' => now()->toDateString(),
            'customer' => 'PT Sheet',
            'letterhead_pt' => 'NTI',
            'tax_rate' => 11,
            'shipping_cost' => 25000,
            'include_shipping' => true,
            'global_discount_type' => 'amount',
            'global_discount_value' => 100000,
            'status' => 'draft',
        ]);

        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Kamera',
            'option_group' => 'Opsi 1',
            'quantity' => 1,
            'unit_price' => 1000000,
            'discount_type' => 'percent',
            'discount_value' => 10,
        ]);
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Instalasi',
            'option_group' => 'Opsi 2',
            'item_category' => 'installation',
            'quantity' => 1,
            'unit_price' => 500000,
            'discount_type' => 'amount',
            'discount_value' => 0,
        ]);
        $proposal->recalculate();

        return $proposal->fresh();
    }

    public function test_tab_name_uses_sequence_product_and_customer(): void
    {
        $this->assertSame('109 - Kamera - PT Sheet', QuotationSheetPayload::tabName($this->proposal()));
        $this->assertSame('109/NTI-IM/2026', QuotationSheetPayload::rootNumber('109R1/NTI-IM/2026'));
    }

    public function test_nti_service_duration_months_maps_to_f_without_shifting_other_columns(): void
    {
        $proposal = $this->proposal();
        $item = $proposal->items()->where('item_category', '!=', 'installation')->firstOrFail();
        $item->update(['service_duration_months' => 12]);

        $payload = QuotationSheetPayload::build($proposal->fresh());
        $row = $payload['blocks'][0]['product_rows'][0];
        $this->assertSame(12, $row[3]);

        $cells = QuotationSheetLayout::itemRowCells([$row], 'NTI');
        $this->assertSame(12, $cells[0]['F13']);
        $this->assertArrayHasKey('G13', $cells[0]);
        $this->assertArrayHasKey('H13', $cells[0]);
        $this->assertArrayHasKey('L13', $cells[0]);
    }

    public function test_revision_tab_name_gets_r_suffix_without_changing_original_name(): void
    {
        $proposal = $this->proposal();
        $proposal->update([
            'custom_file_name' => '001 - APC - PT Elang Sukses',
            'revision_number' => 0,
        ]);
        $this->assertSame('001 - APC - PT Elang Sukses', QuotationSheetPayload::tabName($proposal->fresh()));

        $proposal->update(['revision_number' => 1]);
        $this->assertSame('001R1 - APC - PT Elang Sukses', QuotationSheetPayload::tabName($proposal->fresh()));

        $proposal->update([
            'custom_file_name' => '001R1 - APC - PT Elang Sukses',
            'revision_number' => 2,
        ]);
        $this->assertSame('001R2 - APC - PT Elang Sukses', QuotationSheetPayload::tabName($proposal->fresh()));
    }

    public function test_sync_revision_creates_new_tab_and_keeps_parent_tab_record(): void
    {
        $sales = User::factory()->create(['name' => 'Irfan']);
        $original = Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $sales->id,
            'created_by' => $sales->id,
            'proposal_number' => '001/NTI-IM/2026',
            'sequence_number' => 1,
            'revision_number' => 0,
            'company_code' => 'NTI',
            'quotation_year' => 2026,
            'proposal_date' => now()->toDateString(),
            'customer' => 'PT Elang Sukses',
            'letterhead_pt' => 'NTI',
            'custom_file_name' => '001 - APC - PT Elang Sukses',
            'google_sheet_tab_name' => '001 - APC - PT Elang Sukses',
            'status' => 'sent',
            'is_latest' => false,
        ]);
        $revision = Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $sales->id,
            'created_by' => $sales->id,
            'parent_quotation_id' => $original->id,
            'proposal_number' => '001R1/NTI-IM/2026',
            'sequence_number' => 1,
            'revision_number' => 1,
            'company_code' => 'NTI',
            'quotation_year' => 2026,
            'proposal_date' => now()->toDateString(),
            'customer' => 'PT Elang Sukses',
            'letterhead_pt' => 'NTI',
            'custom_file_name' => '001 - APC - PT Elang Sukses',
            'status' => 'draft',
            'is_latest' => true,
        ]);
        $revision->items()->create([
            'description' => 'APC',
            'quantity' => 1,
            'unit' => 'UNIT',
            'unit_price' => 1000000,
            'subtotal' => 1000000,
        ]);

        SalesQuotationMapping::create([
            'sales_name' => 'Irfan',
            'company_code' => 'NTI',
            'sales_code' => 'IM',
            'spreadsheet_title' => 'Q-IM-2026-NTI',
            'spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);
        GoogleSheetsSetting::create([
            'access_token' => 'fake-access-token',
            'refresh_token' => 'fake-refresh-token',
            'expires_at' => now()->addHour(),
        ]);

        $this->mock(GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('duplicateQuotationTab')
                ->once()
                ->with(
                    '1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
                    'TEMPLATE',
                    '001R1 - APC - PT Elang Sukses',
                    'NTI',
                )
                ->andReturn(['id' => 777, 'title' => '001R1 - APC - PT Elang Sukses']);
            $mock->shouldReceive('fillQuotationTemplate')->once();
        });

        $result = app(QuotationSheetSyncService::class)->sync($revision);

        $this->assertSame('synced', $result['status']);
        $this->assertSame('001R1 - APC - PT Elang Sukses', $result['tab']);
        $this->assertSame('001 - APC - PT Elang Sukses', $original->fresh()->google_sheet_tab_name);
        $this->assertSame('001R1 - APC - PT Elang Sukses', $revision->fresh()->google_sheet_tab_name);
    }

    public function test_custom_file_name_overrides_tab_and_pdf_file_name(): void
    {
        $proposal = $this->proposal();
        $proposal->update(['custom_file_name' => '001 - APC - PT Elang Sukses']);

        $this->assertSame('001 - APC - PT Elang Sukses', QuotationSheetPayload::tabName($proposal->fresh()));
        $this->assertSame('001 - APC - PT Elang Sukses.pdf', QuotationSheetPayload::pdfFileName($proposal->fresh()));
    }

    public function test_default_file_name_uses_first_line_and_sanitizes_forbidden_characters(): void
    {
        $proposal = $this->proposal();
        $proposal->items()->delete();
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => "APC / Rack [Baru]\n- Spesifikasi baris kedua: 42U",
            'option_group' => 'Opsi 1',
            'quantity' => 1,
            'unit' => 'unit',
            'unit_price' => 1000000,
        ]);
        $proposal->update(['customer' => 'PT Elang ? Sukses: Jaya', 'sequence_number' => 1, 'company_code' => 'NTI']);
        $proposal = $proposal->fresh();

        $name = QuotationSheetPayload::tabName($proposal);

        $this->assertSame('001 - APC Rack Baru - PT Elang Sukses Jaya', $name);
        $this->assertDoesNotMatchRegularExpression('#[\\\\/:*?"\[\]]#', $name);
    }

    public function test_item_header_places_disc_between_price_and_total(): void
    {
        $payload = QuotationSheetPayload::build($this->proposal());

        $price = array_search('Price / Pricelist', $payload['item_header'], true);
        $disc = array_search('Disc', $payload['item_header'], true);
        $total = array_search('Total Price', $payload['item_header'], true);

        $this->assertNotFalse($price);
        $this->assertSame($price + 1, $disc);
        $this->assertSame($disc + 1, $total);
    }

    public function test_payload_contains_multi_option_blocks_shipping_and_vat(): void
    {
        $payload = QuotationSheetPayload::build($this->proposal());
        $flat = collect($payload['values'])->flatten()->map(fn ($v) => (string) $v)->implode(' | ');

        $this->assertStringContainsString('OPTION 1', strtoupper($flat));
        $this->assertStringContainsString('OPTION 2', strtoupper($flat));
        $this->assertStringContainsString('Grand Total Option 1', $flat);
        $this->assertStringContainsString('VAT', $flat);
        $this->assertStringContainsString('Shipping', $flat);
    }

    public function test_recap_values_use_six_standard_columns(): void
    {
        $values = QuotationSheetPayload::recapValues($this->proposal());

        $this->assertCount(6, $values);
        $this->assertSame('PT Sheet', $values[1]);
        $this->assertSame('Irfan', $values[2]);
        $this->assertSame('109R1/NTI-IM/2026', $values[3]);
    }

    public function test_sync_failure_returns_friendly_warning_instead_of_throwing(): void
    {
        $proposal = $this->proposal();

        SalesQuotationMapping::create([
            'sales_name' => 'Irfan',
            'company_code' => 'NTI',
            'sales_code' => 'IM',
            'spreadsheet_title' => 'Q-IM-2026-NTI',
            'spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);

        GoogleSheetsSetting::create([
            'access_token' => 'fake-access-token',
            'refresh_token' => 'fake-refresh-token',
            'expires_at' => now()->addHour(),
        ]);

        $this->mock(GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('duplicateQuotationTab')
                ->once()
                ->andThrow(new RuntimeException('Google is offline'));
        });

        $result = app(QuotationSheetSyncService::class)->sync($proposal);

        $this->assertSame('failed', $result['status']);
        $this->assertStringContainsString('Google is offline', (string) $result['warning']);
        $this->assertNull($proposal->fresh()->google_sheet_tab_name);
    }
}
