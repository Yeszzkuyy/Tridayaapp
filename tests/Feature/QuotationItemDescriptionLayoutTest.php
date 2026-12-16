<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationItemDescriptionLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    private function assertItemRowLayout(string $html, int $index = 0): void
    {
        $name = 'items['.$index.'][description]';
        $pattern = '/<textarea[^>]*name="'.preg_quote($name, '/').'"[^>]*rows="3"[^>]*data-proposal-description[^>]*style="resize: vertical;"[^>]*>(.*?)<\/textarea>/s';

        $this->assertMatchesRegularExpression($pattern, $html);
        $this->assertStringNotContainsString('<input type="text" name="'.$name.'"', $html);

        $topFields = [
            'items['.$index.'][item_code]',
            'items['.$index.'][option_group]',
            'items['.$index.'][item_category]',
            'items['.$index.'][lead_time]',
            'items['.$index.'][product_image]',
        ];
        $descriptionPos = strpos($html, 'name="'.$name.'"');
        $this->assertNotFalse($descriptionPos);

        foreach ($topFields as $field) {
            $fieldPos = strpos($html, 'name="'.$field.'"');
            $this->assertNotFalse($fieldPos, $field.' harus ada di baris atas.');
            $this->assertLessThan($descriptionPos, $fieldPos, $field.' harus berada sebelum Description.');
        }

        $quantityPos = strpos($html, 'name="items['.$index.'][quantity]"');
        $this->assertNotFalse($quantityPos);
        $this->assertGreaterThan($descriptionPos, $quantityPos, 'Kolom hitungan harus berada di bawah Description.');

        $this->assertStringContainsString('proposal-row-number', $html);
    }

    private function assertDeleteItemButton(string $html): void
    {
        $this->assertMatchesRegularExpression(
            '/<button[^>]*data-remove-row[^>]*data-confirm="Apakah Anda yakin menghapus item ini\?"[^>]*data-confirm-cancel="Batal"[^>]*data-confirm-label="Ya"[^>]*>/s',
            $html
        );
        $this->assertStringContainsString('M5 7h14', $html);
        $this->assertStringNotContainsString('name="delete"', $html);
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'data-confirm="Apakah Anda yakin menghapus item ini?"'));
        $this->assertStringContainsString('proposalBindRow(row);', $html);
        $this->assertStringContainsString('Minimal harus ada 1 item dalam quotation.', $html);
        $this->assertStringContainsString("field.name = field.name.replace(/^items\\[[^\\]]+\\]/, 'items[' + index + ']');", $html);
    }

    public function test_sales_create_quotation_uses_full_width_description_textarea_between_top_and_calculation_rows(): void
    {
        $sales = $this->userWithRole('sales');
        $customer = Customer::create(['name' => 'PT Layout Quotation', 'pt_group' => 'NTI']);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
            'kebutuhan' => 'Mobotix for Teknologi Karya Terpadu',
            'incoming_date' => today()->toDateString(),
        ]);

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->getContent();

        $this->assertItemRowLayout($html);
        $this->assertDeleteItemButton($html);
        $this->assertMatchesRegularExpression('/<textarea[^>]*name="items\[__INDEX__\]\[description\]"[^>]*rows="3"/s', $html);
    }

    public function test_inside_sales_retail_create_and_edit_use_same_layout(): void
    {
        $inside = $this->userWithRole('inside-sales');
        $customer = Customer::create(['name' => 'PT Layout Retail', 'pt_group' => 'NTI']);

        $createHtml = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->getContent();
        $this->assertItemRowLayout($createHtml);
        $this->assertDeleteItemButton($createHtml);

        $proposal = Proposal::create([
            'lead_id' => null,
            'proposal_number' => 'Q/2026/12/LAYOUT-'.uniqid(),
            'created_by' => $inside->id,
            'sales_owner_id' => $inside->id,
            'proposal_date' => today()->toDateString(),
            'customer' => $customer->name,
            'project_description' => 'Mobotix for Teknologi Karya Terpadu',
            'status' => 'draft',
            'is_retail' => true,
        ]);
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => "Spesifikasi baris satu\nSpesifikasi baris dua",
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_price' => 1000000,
            'discount' => 0,
            'subtotal' => 1000000,
        ]);

        $editHtml = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.edit', $proposal))
            ->assertOk()
            ->getContent();

        $this->assertItemRowLayout($editHtml);
        $this->assertDeleteItemButton($editHtml);
        $this->assertStringContainsString("Spesifikasi baris satu\nSpesifikasi baris dua", $editHtml);
    }
}
