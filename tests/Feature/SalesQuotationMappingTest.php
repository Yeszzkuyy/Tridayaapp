<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Proposal;
use App\Models\SalesQuotationMapping;
use App\Models\User;
use App\Services\QuotationNumberService;
use App\Support\QuotationSheetLayout;
use Database\Seeders\SalesQuotationMappingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesQuotationMappingTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_creates_all_21_rows(): void
    {
        User::factory()->create(['name' => 'Irfan']);
        User::factory()->create(['name' => 'Jeremy']);
        User::factory()->create(['name' => 'Ardian Widhi Prabowo']);
        User::factory()->create(['name' => 'Christina Yoan']);
        User::factory()->create(['name' => 'Felisia']);
        User::factory()->create(['name' => 'Adi Santosa']);
        $yanitaUser = User::factory()->create(['name' => 'Yanita']);

        $this->seed(SalesQuotationMappingSeeder::class);
        $this->seed(SalesQuotationMappingSeeder::class);

        $this->assertDatabaseCount('sales_quotation_mappings', 21);

        $mgk = SalesQuotationMapping::where('company_code', 'MGK')->orderBy('id')->get();
        $this->assertSame(['Adi', 'Yanita', 'Yoan', 'Dini', 'Aldy'], $mgk->pluck('sales_name')->all());
        $this->assertSame(['AS', 'YT', 'YC', 'PP', 'RE'], $mgk->pluck('sales_code')->all());

        $yanitaMgk = $mgk->firstWhere('sales_name', 'Yanita');
        $this->assertSame($yanitaUser->id, $yanitaMgk->user_id);
        $this->assertSame('Q-YT-MGK-2026', $yanitaMgk->spreadsheet_title);
        $this->assertTrue($yanitaMgk->is_active);
        $this->assertDatabaseMissing('sales_quotation_mappings', [
            'company_code' => 'MGK',
            'sales_name' => 'Hendry',
        ]);

        $irfan = SalesQuotationMapping::where('sales_name', 'Irfan')->where('company_code', 'NTI')->firstOrFail();
        $this->assertNotNull($irfan->user_id);
        $this->assertSame('IM', $irfan->sales_code);
        $this->assertSame('Q-IM-2026-NTI', $irfan->spreadsheet_title);

        $jeremi = SalesQuotationMapping::where('sales_name', 'Jeremi')->where('company_code', 'NTI')->firstOrFail();
        $this->assertSame('Jeremy', $jeremi->user?->name);

        $ardian = SalesQuotationMapping::where('sales_name', 'Ardian Widhi P.')->firstOrFail();
        $this->assertSame('Ardian Widhi Prabowo', $ardian->user?->name);

        $felicia = SalesQuotationMapping::where('sales_name', 'Felicia')->where('company_code', 'WANI')->firstOrFail();
        $this->assertSame('Felisia', $felicia->user?->name);
        $this->assertSame('QUO-FL 2026', $felicia->spreadsheet_title);

        $yoan = SalesQuotationMapping::where('sales_name', 'Yoan')->firstOrFail();
        $this->assertSame('Christina Yoan', $yoan->user?->name);

        $recap = SalesQuotationMapping::where('company_code', 'ALL')->firstOrFail();
        $this->assertSame('List Quotation', $recap->sales_name);
        $this->assertSame('RECAP', $recap->sales_code);
        $this->assertSame('CURRENT_MONTH', $recap->template_tab_name);
        $this->assertNull($recap->user_id);
    }

    public function test_missing_user_is_allowed_and_existing_link_is_preserved_on_reseed(): void
    {
        $this->seed(SalesQuotationMappingSeeder::class);

        $dini = SalesQuotationMapping::where('sales_name', 'Dini')->where('company_code', 'NTI')->firstOrFail();
        $this->assertNull($dini->user_id);

        $user = User::factory()->create(['name' => 'Dini']);
        $dini->update(['user_id' => $user->id]);

        $this->seed(SalesQuotationMappingSeeder::class);

        $this->assertSame($user->id, $dini->fresh()->user_id);
        $this->assertDatabaseCount('sales_quotation_mappings', 21);
    }

    public function test_reseed_removes_obsolete_hendry_mgk_mapping(): void
    {
        SalesQuotationMapping::create([
            'sales_name' => 'Hendry',
            'company_code' => 'MGK',
            'sales_code' => 'HS',
            'spreadsheet_title' => 'Q-HS-MGK-2026',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);

        $this->seed(SalesQuotationMappingSeeder::class);
        $this->seed(SalesQuotationMappingSeeder::class);

        $this->assertDatabaseCount('sales_quotation_mappings', 21);
        $this->assertDatabaseMissing('sales_quotation_mappings', [
            'company_code' => 'MGK',
            'sales_name' => 'Hendry',
        ]);
        $this->assertDatabaseMissing('sales_quotation_mappings', [
            'company_code' => 'MGK',
            'sales_code' => 'HS',
        ]);
        $this->assertDatabaseHas('sales_quotation_mappings', [
            'company_code' => 'MGK',
            'sales_name' => 'Yanita',
            'sales_code' => 'YT',
            'spreadsheet_title' => 'Q-YT-MGK-2026',
            'is_active' => true,
        ]);
    }

    public function test_mgk_yanita_numbering_revision_and_sync_target(): void
    {
        $yanita = User::factory()->create(['name' => 'Yanita']);
        $mapping = SalesQuotationMapping::create([
            'user_id' => $yanita->id,
            'sales_name' => 'Yanita',
            'company_code' => 'MGK',
            'sales_code' => 'YT',
            'spreadsheet_title' => 'Q-YT-MGK-2026',
            'spreadsheet_id' => '1YanitaMgkSpreadsheet0000000000000',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);

        $numbers = app(QuotationNumberService::class);
        $number = $numbers->next('MGK', $yanita, 2026);

        $this->assertSame('YT', $number['user_initials']);
        $this->assertSame('001-MGK-YT/2026', $number['proposal_number']);

        $proposal = Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $yanita->id,
            'created_by' => $yanita->id,
            'proposal_number' => $number['proposal_number'],
            'company_code' => 'MGK',
            'letterhead_pt' => 'MGK',
            'quotation_year' => 2026,
            'sequence_number' => $number['sequence_number'],
            'revision_number' => 0,
            'user_initials' => $number['user_initials'],
            'proposal_date' => '2026-12-16',
            'customer' => 'PT Klien MGK',
            'grand_total' => 1000000,
            'status' => 'draft',
        ]);

        $this->assertSame($mapping->id, $proposal->quotationMapping()?->id);
        $this->assertSame('Q-YT-MGK-2026', $proposal->quotationMapping()?->spreadsheet_title);
        $this->assertSame('No. 001-MGK-YT/2026', QuotationSheetLayout::headerCells($proposal, 'MGK')['I1']);
        $this->assertSame('001R1-MGK-YT/2026', $numbers->nextRevision($proposal)['proposal_number']);
    }

    public function test_numbering_uses_sales_owner_mapping_not_logged_in_inside_sales(): void
    {
        $owner = User::factory()->create(['name' => 'Irfan']);
        $inside = User::factory()->create(['name' => 'Audi']);

        SalesQuotationMapping::create([
            'user_id' => $owner->id,
            'sales_name' => 'Irfan',
            'company_code' => 'NTI',
            'sales_code' => 'IM',
            'spreadsheet_title' => 'Q-IM-2026-NTI',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);

        $numbers = app(QuotationNumberService::class);

        // Walaupun yang login Inside Sales, nomor tetap memakai mapping
        // Sales pemilik klien (Irfan) pada PT tersebut.
        $this->actingAs($inside);

        $ownerNumber = $numbers->next('NTI', $owner, 2026);
        $this->assertSame('IM', $ownerNumber['user_initials']);
        $this->assertSame('001/NTI-IM/2026', $ownerNumber['proposal_number']);

        $insideNumber = $numbers->next('NTI', $inside, 2026);
        $this->assertSame('A', $insideNumber['user_initials']);
        $this->assertSame('001/NTI-A/2026', $insideNumber['proposal_number']);
    }

    public function test_unlinked_mapping_is_resolved_by_sales_name(): void
    {
        $user = User::factory()->create(['name' => 'Ardian Widhi Prabowo']);

        $mapping = SalesQuotationMapping::create([
            'user_id' => null,
            'sales_name' => 'Ardian Widhi P.',
            'company_code' => 'NTI',
            'sales_code' => 'AWP',
            'spreadsheet_title' => 'Q-AWP-2026-NTI',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);

        $this->assertSame($mapping->id, SalesQuotationMapping::forOwner($user->id, 'NTI')?->id);
        $this->assertNull(SalesQuotationMapping::forOwner($user->id, 'MGK'));
    }

    public function test_proposal_mapping_follows_lead_owner_not_proposal_creator(): void
    {
        $owner = User::factory()->create(['name' => 'Irfan']);
        $inside = User::factory()->create(['name' => 'Audi']);

        $mapping = SalesQuotationMapping::create([
            'user_id' => $owner->id,
            'sales_name' => 'Irfan',
            'company_code' => 'NTI',
            'sales_code' => 'IM',
            'spreadsheet_title' => 'Q-IM-2026-NTI',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'name' => 'PT Mapping Test',
            'pt_group' => 'NTI',
            'created_by' => $owner->id,
        ]);

        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $owner->id,
        ]);

        $proposal = Proposal::create([
            'lead_id' => $lead->id,
            'proposal_number' => '001/NTI-IM/2026',
            'company_code' => 'NTI',
            'quotation_year' => 2026,
            'sequence_number' => 1,
            'revision_number' => 0,
            'created_by' => $inside->id,
            'proposal_date' => today(),
            'customer' => $customer->name,
            'letterhead_pt' => 'NTI',
            'grand_total' => 1000000,
            'status' => 'draft',
        ]);

        $this->assertSame($mapping->id, $proposal->quotationMapping()?->id);
    }
}
