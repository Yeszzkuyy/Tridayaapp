<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\SizingProject;
use App\Models\WorkType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SizingSimulationTest extends TestCase
{
    use RefreshDatabase;

    private function makeProject(): Project
    {
        $customer = Customer::firstOrCreate(['name' => 'PT Simulasi']);
        $workType = WorkType::firstOrCreate(['name' => 'Instalasi']);

        return Project::withoutEvents(fn () => Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'project_name' => 'Project Simulasi',
        ]));
    }

    public function test_technician_can_open_simulation_page(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.simulasi'))
            ->assertOk()
            ->assertSee('aria-label="Back"', false)
            ->assertSee('href="'.route('teknisi.sizing-projects.index').'"', false);
    }

    public function test_sizing_list_hides_sales_pic_column(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.index'))
            ->assertOk()
            ->assertDontSee(__('Sales PIC'));
    }

    public function test_sales_cannot_open_simulation_page(): void
    {
        $u = $this->makeUserWithRole([], 'sales');

        $this->actingAs($u)->get(route('teknisi.sizing-projects.simulasi'))->assertForbidden();
    }

    public function test_technician_can_save_simulation_result(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $project = $this->makeProject();

        $res = $this->actingAs($u)->post(route('teknisi.sizing-projects.simulasi.store'), [
            'project_id' => $project->id,
            'simulation_type' => 'plts',
            'simulation_data' => [
                'system' => 'Hybrid',
                'panel_kwp' => '1.5 kWp',
                'panel_count' => 3,
                'battery_kwh' => '5.1 kWh',
                'inverter_kw' => '3.6 kW',
                'cost_range' => 'Rp 10 juta - 15 juta',
                'summary' => 'Panel 1.5 kWp, baterai Lithium 5.1 kWh',
                'specs' => "Sistem Hybrid\nPanel 1.5 kWp",
            ],
        ]);

        $res->assertRedirect();

        $this->assertDatabaseHas('sizing_projects', [
            'project_id' => $project->id,
            'simulation_type' => 'plts',
            'quantity' => 3,
        ]);

        $sizing = SizingProject::where('simulation_type', 'plts')->first();
        $this->assertNotNull($sizing);
        $this->assertSame('draft', $sizing->status);
        $this->assertSame('Hybrid', $sizing->simulation_data['system']);
        $this->assertSame('Panel 1.5 kWp, baterai Lithium 5.1 kWh', $sizing->recommendation);
    }

    public function test_technician_can_save_simulation_json_string_from_form(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $project = $this->makeProject();

        $payload = json_encode([
            'system' => 'On Grid',
            'panel_kwp' => '2.2 kWp',
            'panel_count' => 4,
            'summary' => 'Panel 2.2 kWp tanpa baterai',
            'specs' => 'Sistem On Grid',
        ]);

        $this->actingAs($u)->post(route('teknisi.sizing-projects.simulasi.store'), [
            'project_id' => $project->id,
            'simulation_type' => 'plts',
            'simulation_data' => $payload,
        ])->assertRedirect();

        $sizing = SizingProject::where('simulation_type', 'plts')->first();
        $this->assertNotNull($sizing);
        $this->assertSame('On Grid', $sizing->simulation_data['system']);
    }

    public function test_invalid_simulation_json_is_rejected(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $project = $this->makeProject();

        $this->actingAs($u)->post(route('teknisi.sizing-projects.simulasi.store'), [
            'project_id' => $project->id,
            'simulation_type' => 'plts',
            'simulation_data' => '{bukan json}',
        ])->assertSessionHasErrors('simulation_data');

        $this->assertDatabaseCount('sizing_projects', 0);
    }

    public function test_simulation_detail_shows_house_visual_and_hides_generic_notes(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $project = $this->makeProject();
        $sizing = SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $u->id,
            'status' => 'draft',
            'simulation_type' => 'plts',
            'simulation_data' => [
                'system' => 'On Grid',
                'panel_kwp' => '2.2 kWp',
                'panel_count' => 4,
                'panel_wp' => 550,
                'battery_kwh' => '0 kWh',
                'inverter_kw' => '3.6 kW',
                'summary' => 'Panel 2.2 kWp tanpa baterai',
            ],
            'topology' => 'data topology lama',
            'technical_notes' => 'catatan teknis lama',
            'recommendation' => 'rekomendasi simulasi',
        ]);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.show', $sizing))
            ->assertOk()
            ->assertSee('sizing-house-illustration')
            ->assertSee('4 panels')
            ->assertSee('No battery')
            ->assertSee('PLN')
            ->assertDontSee(__('Topology'))
            ->assertDontSee(__('Technical Notes'))
            ->assertDontSee(__('Notes'))
            ->assertDontSee(__('Attachments'))
            ->assertDontSee('data topology lama')
            ->assertDontSee('catatan teknis lama');
    }

    public function test_view_only_technician_cannot_save(): void
    {
        $u = $this->makeUserWithRole([], 'prakerin-technician');
        $project = $this->makeProject();

        $this->actingAs($u)->post(route('teknisi.sizing-projects.simulasi.store'), [
            'project_id' => $project->id,
            'simulation_type' => 'plts',
            'simulation_data' => ['summary' => 'x'],
        ])->assertForbidden();
    }

    public function test_save_requires_project(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $this->actingAs($u)->post(route('teknisi.sizing-projects.simulasi.store'), [
            'simulation_type' => 'plts',
            'simulation_data' => ['summary' => 'x'],
        ])->assertSessionHasErrors('project_id');
    }
}
