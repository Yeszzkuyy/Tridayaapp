<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationSalesOwnerDropdownTest extends TestCase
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

    private function salesUserIdFromHtml(string $html): ?string
    {
        if (preg_match('/<input type="hidden" name="sales_owner_id"[^>]*value="([^"]*)"/', $html, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public function test_sales_owner_dropdown_is_limited_ordered_az_and_searchable(): void
    {
        $inside = $this->userWithRole('inside-sales', ['name' => 'Tester Inside']);
        $customers = collect();

        $yoan = $this->userWithRole('management', ['name' => 'Christina Yoan']);
        $yanita = $this->userWithRole('management', ['name' => 'Yanita, S.E.']);
        $tsamara = $this->userWithRole('sales', ['name' => 'Tsamara']);
        $jeremy = $this->userWithRole('sales', ['name' => 'Jeremy']);
        $irfan = $this->userWithRole('sales', ['name' => 'Irfan']);
        $felisia = $this->userWithRole('sales', ['name' => 'Felisia']);
        $dini = $this->userWithRole('inside-sales', ['name' => 'Dini']);
        $deby = $this->userWithRole('sales', ['name' => 'Deby']);
        $ayu = $this->userWithRole('management', ['name' => 'Ayu']);
        $ardian = $this->userWithRole('management', ['name' => 'Ardian Widhi Prabowo']);
        $aldy = $this->userWithRole('inside-sales', ['name' => 'Aldy']);
        $adi = $this->userWithRole('sales', ['name' => 'Adi Santosa']);

        $this->userWithRole('sales', ['name' => 'Hendry']); // tidak masuk daftar baku
        $deletedAdi = $this->userWithRole('sales', ['name' => 'Adi Dihapus']);
        $deletedAdi->delete();

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->getContent();

        preg_match('/name="sales_owner_id".*?data-options=\'([^\']+)\'/s', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'Data opsi Sales Owner harus ditemukan.');

        $options = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);
        $labels = array_column($options, 'label');
        $values = array_column($options, 'value');

        $expectedLabels = [
            'Adi', 'Aldy', 'Ardian Widhi P.', 'Ayu', 'Deby', 'Dini',
            'Felicia', 'Irfan', 'Jeremi', 'Tsamara', 'Yanita', 'Yoan',
        ];
        $expectedValues = array_map('strval', [
            $adi->id, $aldy->id, $ardian->id, $ayu->id, $deby->id, $dini->id,
            $felisia->id, $irfan->id, $jeremy->id, $tsamara->id, $yanita->id, $yoan->id,
        ]);

        $this->assertSame($expectedLabels, $labels);
        $this->assertSame($expectedValues, $values);
        $this->assertStringNotContainsString('Hendry', json_encode($labels));
        $this->assertStringNotContainsString((string) $deletedAdi->id, json_encode($values));
        $this->assertStringContainsString('data-searchable="1"', $html);
        $this->assertStringContainsString('data-search-placeholder="Search sales..."', $html);
    }

    public function test_old_input_and_lead_prefill_select_the_matching_sales_owner(): void
    {
        $superAdmin = $this->userWithRole('super-admin', ['name' => 'Super Tester']);
        $inside = $this->userWithRole('inside-sales', ['name' => 'Inside Tester']);

        $adi = $this->userWithRole('sales', ['name' => 'Adi Santosa']);
        $irfan = $this->userWithRole('sales', ['name' => 'Irfan']);
        $dini = $this->userWithRole('inside-sales', ['name' => 'Dini']);

        $oldHtml = $this->actingAs($inside)
            ->withSession(['_old_input' => ['sales_owner_id' => (string) $adi->id]])
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->getContent();

        $this->assertSame((string) $adi->id, $this->salesUserIdFromHtml($oldHtml));
        $this->assertStringContainsString('data-value="'.$adi->id.'"', $oldHtml);

        $this->flushSession();

        $lead = Lead::create([
            'customer_id' => Customer::create(['name' => 'PT Prefill Sales Owner', 'pt_group' => 'NTI'])->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $irfan->id,
            'kebutuhan' => 'Prefill owner',
            'incoming_date' => today()->toDateString(),
        ]);

        $leadHtml = $this->actingAs($superAdmin)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->getContent();

        $this->assertSame((string) $irfan->id, $this->salesUserIdFromHtml($leadHtml));
        $this->assertStringContainsString('data-value="'.$irfan->id.'"', $leadHtml);

        $proposal = Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $dini->id,
            'created_by' => $inside->id,
            'proposal_number' => 'Q/OWNER/'.uniqid(),
            'proposal_date' => today()->toDateString(),
            'customer' => 'PT Edit Sales Owner',
            'status' => 'draft',
            'is_retail' => true,
        ]);

        $editHtml = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.edit', $proposal))
            ->assertOk()
            ->getContent();

        $this->assertSame((string) $dini->id, $this->salesUserIdFromHtml($editHtml));
        $this->assertStringContainsString('data-value="'.$dini->id.'"', $editHtml);
    }
}
