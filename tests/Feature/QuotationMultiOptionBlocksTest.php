<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use App\Support\QuotationSheetPayload;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationMultiOptionBlocksTest extends TestCase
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

    public function test_retail_create_renders_default_option_block_with_header_title_add_item_and_own_summary(): void
    {
        $inside = $this->userWithRole('inside-sales');

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-option-group="Option 1"', $html);
        $this->assertStringContainsString('name="option_labels[Option 1]"', $html);
        $this->assertStringContainsString('data-option-label-input', $html);
        $this->assertStringContainsString('data-option-summary="Option 1"', $html);
        $this->assertStringContainsString('Subtotal Option 1', $html);
        $this->assertStringContainsString('VAT Option 1', $html);
        $this->assertStringContainsString('Shipping Option 1', $html);
        $this->assertStringContainsString('Grand Total Option 1', $html);
        $this->assertStringContainsString('proposalAddRowForOption(this)', $html);
        $this->assertStringContainsString('data-remove-option', $html);
        $this->assertStringContainsString('data-confirm="Apakah Anda yakin menghapus opsi ini?"', $html);
        $this->assertStringContainsString('id="proposal-option-template"', $html);
        $this->assertStringNotContainsString('Opsi 1', $html);

        $summaryPos = strpos($html, 'Grand Total Option 1');
        $addOptionPos = strpos($html, __('Add Option'));
        $this->assertNotFalse($summaryPos);
        $this->assertNotFalse($addOptionPos);
        $this->assertLessThan($addOptionPos, $summaryPos, 'Tombol Add Option harus berada di bawah ringkasan opsi terakhir.');
    }

    public function test_option_word_follows_active_locale_indonesian_and_english(): void
    {
        $inside = $this->userWithRole('inside-sales');
        $inside->update(['preferences' => array_merge($inside->preferences ?? [], ['locale' => 'id'])]);

        $idHtml = $this->actingAs($inside->fresh())
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('data-option-group="Opsi 1"', $idHtml);
        $this->assertStringContainsString('name="option_labels[Opsi 1]"', $idHtml);
        $this->assertStringContainsString('Subtotal Opsi 1', $idHtml);
        $this->assertStringContainsString('Grand Total Opsi 1', $idHtml);
        $this->assertStringNotContainsString('Option 1', $idHtml);

        $inside->update(['preferences' => array_merge($inside->preferences ?? [], ['locale' => 'en'])]);
        $enHtml = $this->actingAs($inside->fresh())
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('data-option-group="Option 1"', $enHtml);
        $this->assertStringContainsString('name="option_labels[Option 1]"', $enHtml);
        $this->assertStringContainsString('Subtotal Option 1', $enHtml);
        $this->assertStringContainsString('Grand Total Option 1', $enHtml);
        $this->assertStringNotContainsString('Opsi 1', $enHtml);
    }

    public function test_edit_renders_separate_option_blocks_with_custom_label_and_totals(): void
    {
        $inside = $this->userWithRole('inside-sales');
        $customer = Customer::create(['name' => 'PT Multi Opsi', 'pt_group' => 'NTI']);
        $proposal = Proposal::create([
            'lead_id' => null,
            'sales_owner_id' => $inside->id,
            'created_by' => $inside->id,
            'proposal_number' => 'Q/MULTI/'.uniqid(),
            'proposal_date' => today()->toDateString(),
            'customer' => $customer->name,
            'project_description' => 'Multi opsi',
            'status' => 'draft',
            'tax_rate' => 11,
            'shipping_cost' => 100000,
            'include_shipping' => true,
            'is_retail' => true,
        ]);
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Produk Opsi 1',
            'option_group' => 'Opsi 1',
            'option_label' => 'Paket Standar',
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_price' => 1000000,
            'discount_type' => 'amount',
            'discount_value' => 0,
        ]);
        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'description' => 'Produk Opsi 2',
            'option_group' => 'Opsi 2',
            'option_label' => 'Paket Hemat',
            'quantity' => 1,
            'unit' => 'pcs',
            'unit_price' => 500000,
            'discount_type' => 'amount',
            'discount_value' => 0,
        ]);
        $proposal->recalculate();

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.edit', $proposal))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-option-group="Opsi 1"', $html);
        $this->assertStringContainsString('data-option-group="Opsi 2"', $html);
        $this->assertStringContainsString('value="Paket Standar"', $html);
        $this->assertStringContainsString('value="Paket Hemat"', $html);
        $this->assertStringContainsString('Grand Total Option 1 - Paket Standar', $html);
        $this->assertStringContainsString('Grand Total Option 2 - Paket Hemat', $html);
        $this->assertSame(2, substr_count($html, 'proposal-row-number flex h-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-200">1</div>'));
        $this->assertStringContainsString("let localNumber = 0;", $html);
        $this->assertStringContainsString("block.querySelectorAll('.proposal-row').forEach", $html);

        $options = $proposal->optionTotals();
        $this->assertCount(2, $options);
        $this->assertSame('Paket Standar', $options[0]['label']);
        $this->assertSame('Opsi 1 - Paket Standar', $options[0]['display_name']);
        $this->assertSame('Option 1 - Paket Standar', $options[0]['localized_name']);
        $this->assertSame('Option 1 - Paket Standar', $options[0]['english_name']);
        $this->assertStringContainsString(number_format($options[1]['grand_total'], 0, ',', '.'), $html);

        // Preview/PDF tetap berbahasa Inggris walau akun memakai bahasa Indonesia.
        $inside->update(['preferences' => array_merge($inside->preferences ?? [], ['locale' => 'id'])]);
        $preview = $this->actingAs($inside->fresh())
            ->get(route('sales.proposals.preview', $proposal))
            ->assertOk();
        $preview->assertSee('Subtotal Option 1 - Paket Standar', false);
        $preview->assertSee('VAT Option 1 - Paket Standar', false);
        $preview->assertSee('Grand Total Option 1 - Paket Standar', false);
        $preview->assertSee('Subtotal Option 2 - Paket Hemat', false);
        $preview->assertSee('VAT Option 2 - Paket Hemat', false);
        $preview->assertSee('Grand Total Option 2 - Paket Hemat', false);
    }

    public function test_store_and_update_save_option_label_and_sheets_pdf_data_keep_blocks_separate(): void
    {
        $inside = $this->userWithRole('inside-sales');
        $customer = Customer::create(['name' => 'PT Multi Store', 'pt_group' => 'NTI']);

        $this->actingAs($inside)
            ->post(route('inside-sales.quotations.retail.store'), [
                'customer_id' => $customer->id,
                'customer' => $customer->name,
                'sales_owner_id' => $inside->id,
                'proposal_date' => today()->toDateString(),
                'letterhead_pt' => 'NTI',
                'tax_rate' => 11,
                'is_retail' => 1,
                'option_labels' => [
                    'Opsi 1' => 'Paket Standar',
                    'Opsi 2' => 'Paket Hemat',
                ],
                'items' => [
                    [
                        'description' => 'Barang Opsi 1',
                        'option_group' => 'Opsi 1',
                        'quantity' => 1,
                        'unit' => 'pcs',
                        'unit_price' => 1000000,
                        'discount_type' => 'amount',
                        'discount_value' => 0,
                    ],
                    [
                        'description' => 'Barang Opsi 2',
                        'option_group' => 'Opsi 2',
                        'quantity' => 1,
                        'unit' => 'pcs',
                        'unit_price' => 500000,
                        'discount_type' => 'amount',
                        'discount_value' => 0,
                    ],
                ],
            ])
            ->assertRedirect();

        $proposal = Proposal::query()->latest('id')->firstOrFail();
        $items = $proposal->items()->orderBy('id')->get();

        $this->assertSame(['Opsi 1', 'Opsi 2'], $items->pluck('option_group')->all());
        $this->assertSame(['Paket Standar', 'Paket Hemat'], $items->pluck('option_label')->all());

        $options = $proposal->optionTotals();
        $this->assertCount(2, $options);
        $this->assertSame('Opsi 1 - Paket Standar', $options[0]['display_name']);
        $this->assertSame('Opsi 2 - Paket Hemat', $options[1]['display_name']);
        $this->assertGreaterThan(0, $options[0]['grand_total']);
        $this->assertGreaterThan(0, $options[1]['grand_total']);
        $this->assertEqualsWithDelta((float) $proposal->grand_total, (float) $options->sum('grand_total'), 0.02);

        \Illuminate\Support\Facades\App::setLocale('id');
        $payload = QuotationSheetPayload::build($proposal->fresh());
        \Illuminate\Support\Facades\App::setLocale('en');
        $flat = collect($payload['values'])->flatten()->map(fn ($v) => (string) $v)->implode(' | ');
        $this->assertStringContainsString('Option 1 - Paket Standar', $flat);
        $this->assertStringContainsString('Option 2 - Paket Hemat', $flat);
        $this->assertStringContainsString('Subtotal Option 1 - Paket Standar', $flat);
        $this->assertStringContainsString('Grand Total Option 2 - Paket Hemat', $flat);
        $this->assertSame('Option 1 - Paket Standar', $payload['blocks'][0]['display_name']);
        $this->assertSame('Option 2 - Paket Hemat', $payload['blocks'][1]['display_name']);

        $this->actingAs($inside)
            ->put(route('sales.proposals.update', $proposal), [
                'proposal_date' => today()->toDateString(),
                'option_labels' => [
                    'Opsi 1' => 'Paket Update',
                    'Opsi 2' => '',
                ],
                'items' => [
                    [
                        'description' => 'Barang Opsi 1',
                        'option_group' => 'Opsi 1',
                        'quantity' => 2,
                        'unit' => 'pcs',
                        'unit_price' => 1000000,
                        'discount_type' => 'amount',
                        'discount_value' => 0,
                    ],
                    [
                        'description' => 'Barang Opsi 2',
                        'option_group' => 'Opsi 2',
                        'quantity' => 1,
                        'unit' => 'pcs',
                        'unit_price' => 500000,
                        'discount_type' => 'amount',
                        'discount_value' => 0,
                    ],
                ],
            ])
            ->assertRedirect();

        $updated = $proposal->fresh()->items()->orderBy('id')->get();
        $this->assertSame(['Paket Update', null], $updated->pluck('option_label')->all());
        $this->assertSame(['Opsi 1', 'Opsi 2'], $updated->pluck('option_group')->all());
    }
}
