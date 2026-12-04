<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tahap 2B: kalkulator margin/PPN/diskon, multi-opsi, ongkir, dan instalasi.
 */
class ProposalFlexibleQuotationTest extends TestCase
{
    use RefreshDatabase;

    private function makeProposal(array $attributes = []): Proposal
    {
        return Proposal::create(array_merge([
            'lead_id' => null,
            'proposal_number' => 'Q/FLEX/'.uniqid(),
            'proposal_date' => now()->toDateString(),
            'customer' => 'PT Fleksibel',
            'status' => 'draft',
        ], $attributes));
    }

    public function test_per_line_and_global_discount_plus_shipping_and_vat_are_calculated(): void
    {
        $proposal = $this->makeProposal([
            'global_discount_type' => 'percent',
            'global_discount_value' => 5,
            'shipping_cost' => 50000,
            'include_shipping' => true,
            'tax_rate' => 11,
        ]);

        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Option 1 product',
            'option_group' => 'Opsi 1',
            'quantity' => 2,
            'unit' => 'pcs',
            'unit_price' => 1000000,
            'discount_type' => 'percent',
            'discount_value' => 10,
        ]);

        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Option 2 product',
            'option_group' => 'Opsi 2',
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_price' => 2000000,
            'discount_type' => 'amount',
            'discount_value' => 200000,
        ]);

        $proposal->recalculate();
        $proposal->refresh();

        $this->assertEqualsWithDelta(3600000.0, (float) $proposal->subtotal, 0.01);
        $this->assertEqualsWithDelta(180000.0, (float) $proposal->discount, 0.01);
        $this->assertEqualsWithDelta(376200.0, (float) $proposal->tax, 0.01);
        $this->assertEqualsWithDelta(3846200.0, (float) $proposal->grand_total, 0.01);

        $options = $proposal->optionTotals();
        $this->assertCount(2, $options);
        $this->assertSame('Opsi 1', $options[0]['name']);
        $this->assertEqualsWithDelta(1923100.0, (float) $options[0]['grand_total'], 0.01);
        $this->assertEqualsWithDelta(1923100.0, (float) $options[1]['grand_total'], 0.01);
        $this->assertEqualsWithDelta(
            (float) $proposal->grand_total,
            (float) $options->sum('grand_total'),
            0.01
        );
    }

    public function test_buying_price_include_tax_and_margin_roundup_feed_suggested_price(): void
    {
        $proposal = $this->makeProposal(['tax_rate' => 11]);
        $item = ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Barang modal include PPN',
            'quantity' => 1,
            'unit' => 'pcs',
            'buying_price' => 1110000,
            'buying_price_tax_mode' => 'include',
            'unit_cost' => 1000000,
            'margin_percent' => 12,
            'roundup_step' => -5,
            'unit_price' => 1200000,
            'discount_type' => 'amount',
            'discount_value' => 0,
        ]);

        $this->assertEqualsWithDelta(1000000.0, $item->netBuyingPrice(), 0.01);
        $this->assertEqualsWithDelta(1200000.0, $item->suggestedUnitPrice(), 0.01);
    }

    public function test_single_option_has_no_multi_option_flag(): void
    {
        $proposal = $this->makeProposal();
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Single product',
            'quantity' => 1,
            'unit_price' => 100000,
            'discount_type' => 'amount',
            'discount_value' => 0,
        ]);

        $this->assertFalse($proposal->isMultiOption());
        $this->assertCount(1, $proposal->optionTotals());
    }

    public function test_shipping_row_is_hidden_when_zero(): void
    {
        $proposal = $this->makeProposal([
            'shipping_cost' => 0,
            'include_shipping' => false,
            'tax_rate' => 11,
        ]);
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Product',
            'quantity' => 1,
            'unit_price' => 100000,
            'discount_type' => 'amount',
            'discount_value' => 0,
        ]);
        $proposal->recalculate();

        $this->assertSame(0.0, $proposal->effectiveShippingCost());
        $this->assertEqualsWithDelta(111000.0, (float) $proposal->fresh()->grand_total, 0.01);
    }
}
