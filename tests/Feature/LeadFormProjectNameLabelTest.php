<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadFormProjectNameLabelTest extends TestCase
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

    private function labelOrderAndRequirements(string $html): void
    {
        $projectPos = strpos($html, 'for="kebutuhan"');
        $requirementPos = strpos($html, 'for="project_name"');

        $this->assertNotFalse($projectPos);
        $this->assertNotFalse($requirementPos);
        $this->assertLessThan($requirementPos, $projectPos, 'Project Name harus tampil sebelum Requirement.');

        $projectBlock = substr($html, $projectPos, strpos($html, '</div>', $projectPos) - $projectPos);
        $requirementBlock = substr($html, $requirementPos, strpos($html, '</div>', $requirementPos) - $requirementPos);

        $this->assertStringContainsString(__('Project Name'), $projectBlock);
        $this->assertStringContainsString('text-red-500', $projectBlock);
        $this->assertStringContainsString('name="kebutuhan"', $projectBlock);
        $this->assertMatchesRegularExpression('/<textarea[^>]*name="kebutuhan"[^>]*required/s', $html);

        $this->assertStringContainsString(__('Requirement'), $requirementBlock);
        $this->assertStringContainsString(__('Optional'), $requirementBlock);
        $this->assertStringNotContainsString('text-red-500', $requirementBlock);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="project_name"[^>]*required/s', $html);
    }

    public function test_create_form_puts_required_project_name_before_optional_requirement(): void
    {
        $html = $this->actingAs($this->userWithRole('marketing'))
            ->get(route('leads.create'))
            ->assertOk()
            ->getContent();

        $this->labelOrderAndRequirements($html);
    }

    public function test_edit_form_puts_required_project_name_before_optional_requirement(): void
    {
        $marketing = $this->userWithRole('marketing');
        $customer = Customer::create(['name' => 'PT Edit Label', 'pt_group' => 'NTI']);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'cool',
            'kebutuhan' => 'Mobotix for Teknologi Karya Terpadu',
            'project_name' => 'Catatan requirement opsional',
            'need_type' => 'cctv',
            'incoming_date' => today()->toDateString(),
            'assigned_to' => $marketing->id,
        ]);

        $html = $this->actingAs($marketing)
            ->get(route('leads.edit', $lead))
            ->assertOk()
            ->getContent();

        $this->labelOrderAndRequirements($html);
    }

    public function test_validation_requires_main_project_name_but_allows_optional_requirement(): void
    {
        $marketing = $this->userWithRole('marketing');

        $this->actingAs($marketing)
            ->post(route('leads.store'), [
                'customer_mode' => 'new',
                'customer_name' => 'PT Tanpa Project Name',
                'pt_group' => 'NTI',
                'segment' => 'vendor',
                'need_type' => 'cctv',
                'incoming_date' => today()->toDateString(),
            ])
            ->assertSessionHasErrors('kebutuhan');

        $this->actingAs($marketing)
            ->post(route('leads.store'), [
                'customer_mode' => 'new',
                'customer_name' => 'PT Dengan Project Name',
                'pt_group' => 'NTI',
                'segment' => 'vendor',
                'kebutuhan' => 'Mobotix for Teknologi Karya Terpadu',
                'need_type' => 'cctv',
                'incoming_date' => today()->toDateString(),
            ])
            ->assertRedirect(route('leads.index'));

        $lead = Lead::whereHas('customer', fn ($q) => $q->where('name', 'PT Dengan Project Name'))->firstOrFail();
        $this->assertSame('Mobotix for Teknologi Karya Terpadu', $lead->kebutuhan);
        $this->assertNull($lead->project_name);
    }

    public function test_detail_and_tables_label_main_column_as_project_name(): void
    {
        $marketing = $this->userWithRole('marketing');
        $customer = Customer::create(['name' => 'PT Tabel Label', 'pt_group' => 'NTI']);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'cool',
            'kebutuhan' => 'Mobotix for Teknologi Karya Terpadu',
            'need_type' => 'cctv',
            'incoming_date' => today()->toDateString(),
            'assigned_to' => $marketing->id,
        ]);

        $this->actingAs($marketing)
            ->get(route('leads.show', $lead))
            ->assertOk()
            ->assertSee(__('Project Name'))
            ->assertSee('Mobotix for Teknologi Karya Terpadu');

        $this->actingAs($marketing)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee(__('Project Name'));

        $management = $this->userWithRole('management');
        $this->actingAs($management)
            ->get(route('manage-sales.index'))
            ->assertOk()
            ->assertSee(__('Project Name'));
    }
}
