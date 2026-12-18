<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\SalesQuotationMapping;
use App\Models\User;
use App\Services\QuotationNumberService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationNumberFormatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_quotation_numbers_follow_each_pt_format(): void
    {
        $service = app(QuotationNumberService::class);

        $this->assertSame('001/NTI-TP/2026', $service->makeNumber(1, 'NTI', 'TP', 2026));
        $this->assertSame('001R1/NTI-TP/2026', $service->makeNumber(1, 'NTI', 'TP', 2026, 1));

        $this->assertSame('001-MGK-AS/2026', $service->makeNumber(1, 'MGK', 'AS', 2026));
        $this->assertSame('001R1-MGK-AS/2026', $service->makeNumber(1, 'MGK', 'AS', 2026, 1));

        $this->assertSame('001-TPS-DB2026', $service->makeNumber(1, 'TPS', 'DB', 2026));
        $this->assertSame('001R1-TPS-DB2026', $service->makeNumber(1, 'TPS', 'DB', 2026, 1));

        $this->assertSame('001-FL-WANI-2026', $service->makeNumber(1, 'WANI', 'FL', 2026));
        $this->assertSame('001R1-FL-WANI-2026', $service->makeNumber(1, 'WANI', 'FL', 2026, 1));
    }

    public function test_sequence_number_is_calculated_per_sales_pt_and_year(): void
    {
        $salesA = User::factory()->create(['name' => 'Adi', 'initials' => 'A']);
        $salesB = User::factory()->create(['name' => 'Budi', 'initials' => 'B']);
        $service = app(QuotationNumberService::class);

        $firstA = $service->next('NTI', $salesA, 2026);
        $this->assertSame(1, $firstA['sequence_number']);
        $this->assertSame('001/NTI-A/2026', $firstA['proposal_number']);

        Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $salesA->id,
            'created_by' => $salesA->id,
            'proposal_number' => $firstA['proposal_number'],
            'sequence_number' => $firstA['sequence_number'],
            'revision_number' => 0,
            'company_code' => $firstA['company_code'],
            'quotation_year' => $firstA['quotation_year'],
            'user_initials' => $firstA['user_initials'],
            'proposal_date' => '2026-12-16',
            'customer' => 'PT Uji A',
            'status' => 'draft',
        ]);

        $secondA = $service->next('NTI', $salesA, 2026);
        $this->assertSame(2, $secondA['sequence_number']);
        $this->assertSame('002/NTI-A/2026', $secondA['proposal_number']);

        $firstB = $service->next('NTI', $salesB, 2026);
        $this->assertSame(1, $firstB['sequence_number']);
        $this->assertSame('001/NTI-B/2026', $firstB['proposal_number']);

        $firstAOtherPt = $service->next('MGK', $salesA, 2026);
        $this->assertSame(1, $firstAOtherPt['sequence_number']);

        $firstANextYear = $service->next('NTI', $salesA, 2027);
        $this->assertSame(1, $firstANextYear['sequence_number']);
    }

    public function test_sales_code_comes_from_sales_owner_and_pt_mapping(): void
    {
        $sales = User::factory()->create(['name' => 'Dini']);

        SalesQuotationMapping::create([
            'sales_name' => 'Dini',
            'user_id' => $sales->id,
            'company_code' => 'TPS',
            'sales_code' => 'DB',
            'spreadsheet_title' => 'Q-DB-TPS2026',
            'spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);

        $service = app(QuotationNumberService::class);

        $this->assertSame('DB', $service->initialsFor($sales, 'TPS'));
        $this->assertStringStartsWith('001-TPS-DB2026', $service->generate('TPS', $sales, 2026));
    }
}
