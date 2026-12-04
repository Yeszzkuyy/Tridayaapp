<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationCloneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Storage::fake('private');
    }

    public function test_clone_copies_items_options_margins_and_discounts(): void
    {
        $inside = User::factory()->create()->assignRole('inside-sales');

        $source = Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $inside->id,
            'created_by' => $inside->id,
            'proposal_number' => 'Q/CLONE/'.uniqid(),
            'proposal_date' => now()->toDateString(),
            'customer' => 'PT Clone',
            'is_retail' => true,
            'tax_rate' => 11,
            'shipping_cost' => 15000,
            'include_shipping' => true,
            'global_discount_type' => 'percent',
            'global_discount_value' => 2,
            'status' => 'draft',
        ]);

        Storage::disk('private')->put('proposals/'.$source->id.'/items/source.jpg', 'fake-image');

        ProposalItem::create([
            'proposal_id' => $source->id,
            'description' => 'Produk Opsi 1',
            'product_image_path' => 'proposals/'.$source->id.'/items/source.jpg',
            'option_group' => 'Opsi 1',
            'quantity' => 1,
            'unit' => 'pcs',
            'buying_price' => 1000000,
            'unit_cost' => 1000000,
            'margin_percent' => 10,
            'unit_price' => 1100000,
            'discount_type' => 'percent',
            'discount_value' => 5,
        ]);
        ProposalItem::create([
            'proposal_id' => $source->id,
            'description' => 'Produk Opsi 2',
            'option_group' => 'Opsi 2',
            'quantity' => 2,
            'unit' => 'pcs',
            'buying_price' => 500000,
            'unit_cost' => 500000,
            'margin_percent' => 20,
            'unit_price' => 600000,
            'discount_type' => 'amount',
            'discount_value' => 100000,
        ]);
        $source->recalculate();

        $this->actingAs($inside)
            ->post(route('inside-sales.quotations.clone', $source))
            ->assertRedirect();

        $clone = Proposal::where('id', '!=', $source->id)->latest('id')->firstOrFail();

        $this->assertNotSame($source->proposal_number, $clone->proposal_number);
        $this->assertSame($source->customer, $clone->customer);
        $this->assertTrue($clone->is_retail);
        $this->assertSame('draft', $clone->status);
        $this->assertCount(2, $clone->items()->get());
        $this->assertSame(['Opsi 1', 'Opsi 2'], $clone->items()->orderBy('id')->pluck('option_group')->all());
        $this->assertSame('percent', $clone->items()->orderBy('id')->first()->discount_type);
        $this->assertEqualsWithDelta(10.0, (float) $clone->items()->orderBy('id')->first()->margin_percent, 0.01);
        $this->assertEqualsWithDelta((float) $source->grand_total, (float) $clone->fresh()->grand_total, 0.01);

        $cloneImage = $clone->items()->orderBy('id')->first()->product_image_path;
        $this->assertNotSame('proposals/'.$source->id.'/items/source.jpg', $cloneImage);
        Storage::disk('private')->assertExists($cloneImage);
    }
}
