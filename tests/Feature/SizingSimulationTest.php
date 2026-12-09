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

    private function makeProject(string $name = 'Project Simulasi'): Project
    {
        $customer = Customer::firstOrCreate(['name' => 'PT Simulasi']);
        $workType = WorkType::firstOrCreate(['name' => 'Instalasi']);

        return Project::withoutEvents(fn () => Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'project_name' => $name,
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

    public function test_simulation_page_has_3d_house_scene(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $response = $this->actingAs($u)->get(route('teknisi.sizing-projects.simulasi'))->assertOk();

        $response->assertSee('data-plts-house-3d', false)
            ->assertSee('id="pltsHouse3d"', false)
            ->assertSee('data-space="dak"', false)
            ->assertSee('space:S.space', false)
            ->assertSee('panel_location:S.space', false)
            ->assertSee('data-plts-3d-hint', false)
            ->assertSee(__('Drag to rotate, scroll to zoom'))
            ->assertSee('/vendor/three/three.module.min.js', false);
    }

    public function test_simulation_detail_passes_counts_to_3d_house(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $project = $this->makeProject();
        $sizing = SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $u->id,
            'status' => 'draft',
            'simulation_type' => 'plts',
            'simulation_data' => [
                'system' => 'Hybrid',
                'panel_kwp' => '4.4 kWp',
                'panel_count' => 8,
                'panel_wp' => 550,
                'panel_location' => 'lahan',
                'panel_location_label' => 'Lahan / halaman',
                'battery_kwh' => '10.2 kWh',
                'battery_modules' => 4,
                'inverter_kw' => '3.6 kW',
                'inverter_count' => 1,
                'summary' => 'Panel 4.4 kWp, baterai 10.2 kWh',
            ],
        ]);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.show', $sizing))
            ->assertOk()
            ->assertSee('data-plts-house-3d', false)
            ->assertSee('data-panels="8"', false)
            ->assertSee('data-batteries="4"', false)
            ->assertSee('data-inverters="1"', false)
            ->assertSee('data-grid="1"', false)
            ->assertSee('data-space="lahan"', false)
            ->assertSee(__('Panel location'))
            ->assertSee('Lahan / halaman');
    }

    public function test_legacy_simulation_without_panel_location_uses_pitched_roof(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $project = $this->makeProject();
        $sizing = SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $u->id,
            'status' => 'draft',
            'simulation_type' => 'plts',
            'simulation_data' => [
                'panel_count' => 6,
                'battery_modules' => 2,
                'inverter_count' => 1,
            ],
        ]);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.show', $sizing))
            ->assertOk()
            ->assertSee('data-space="genteng"', false)
            ->assertDontSee('>'.__('Panel location').'</dt>', false);
    }


    public function test_sizing_list_hides_sales_pic_column(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.index'))
            ->assertOk()
            ->assertDontSee(__('Sales PIC'));
    }

    public function test_sizing_list_has_type_tabs(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $response = $this->actingAs($u)->get(route('teknisi.sizing-projects.index'))->assertOk();

        $response->assertSee('aria-label="'.__('Sizing Type').'"', false)
            ->assertSee('type=electric', false)
            ->assertSee('type=video_conference', false)
            ->assertSee(__('Electric'))
            ->assertSee(__('Video Conference'));
    }

    public function test_room_configuration_action_is_in_the_same_row_as_simulation_action(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $response = $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.index', ['type' => 'video_conference']))
            ->assertOk()
            ->assertSee(route('teknisi.sizing-projects.vicon'), false);

        $html = $response->getContent();
        $descriptionPosition = strpos($html, __('Room sizing for screen, camera, microphone, and network needs.'));
        $buttonPosition = strpos($html, route('teknisi.sizing-projects.vicon'));

        $this->assertNotFalse($descriptionPosition);
        $this->assertNotFalse($buttonPosition);
        $this->assertGreaterThan($descriptionPosition, $buttonPosition);
    }

    public function test_plts_simulation_button_only_on_electric_tab(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $simulationUrl = route('teknisi.sizing-projects.simulasi');

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.index', ['type' => 'electric']))
            ->assertOk()
            ->assertSee($simulationUrl, false);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.index', ['type' => 'video_conference']))
            ->assertOk()
            ->assertDontSee($simulationUrl, false);
    }

    public function test_sizing_list_shows_only_selected_type(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $projectElectric = $this->makeProject('Project Arus Listrik');
        $projectVideo = $this->makeProject('Project Ruang Rapat');

        $sizingElectric = SizingProject::create([
            'project_id' => $projectElectric->id,
            'technician_user_id' => $u->id,
            'status' => 'draft',
            'sizing_type' => 'electric',
        ]);
        $sizingVideo = SizingProject::create([
            'project_id' => $projectVideo->id,
            'technician_user_id' => $u->id,
            'status' => 'draft',
            'sizing_type' => 'video_conference',
        ]);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.index'))
            ->assertOk()
            ->assertSee(route('teknisi.sizing-projects.edit', $sizingElectric), false)
            ->assertDontSee(route('teknisi.sizing-projects.edit', $sizingVideo), false);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.index', ['type' => 'video_conference']))
            ->assertOk()
            ->assertSee(route('teknisi.sizing-projects.edit', $sizingVideo), false)
            ->assertDontSee(route('teknisi.sizing-projects.edit', $sizingElectric), false);
    }

    public function test_create_form_follows_selected_tab_type(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.create', ['sizing_type' => 'video_conference']))
            ->assertOk()
            ->assertSee('name="sizing_type"', false)
            ->assertSee('value="video_conference"', false)
            ->assertDontSee('id="sizing_type_electric"', false);
    }

    public function test_sizing_type_is_saved_and_shown_in_detail(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $project = $this->makeProject();

        $response = $this->actingAs($u)->post(route('teknisi.sizing-projects.store'), [
            'project_id' => $project->id,
            'sizing_type' => 'video_conference',
            'status' => 'draft',
            'quantity' => 1,
        ]);

        $response->assertRedirect(route('teknisi.sizing-projects.index', ['type' => 'video_conference']));
        $this->assertDatabaseHas('sizing_projects', [
            'project_id' => $project->id,
            'sizing_type' => 'video_conference',
        ]);

        $sizing = SizingProject::where('sizing_type', 'video_conference')->firstOrFail();

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.index', ['type' => 'video_conference']))
            ->assertOk()
            ->assertSee(route('teknisi.sizing-projects.edit', $sizing), false);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.show', $sizing))
            ->assertOk()
            ->assertSee(__('Video Conference'))
            ->assertSee('prose-3dy', false);
    }

    public function test_sizing_type_rejects_unknown_values(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $project = $this->makeProject();

        $this->actingAs($u)
            ->post(route('teknisi.sizing-projects.store'), [
                'project_id' => $project->id,
                'sizing_type' => 'unknown',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('sizing_type');

        $this->assertDatabaseCount('sizing_projects', 0);
    }

    public function test_sizing_type_stays_when_editing(): void
    {
        $u = $this->makeUserWithRole([], 'technician');
        $project = $this->makeProject();
        $sizing = SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $u->id,
            'status' => 'draft',
            'sizing_type' => 'video_conference',
        ]);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.edit', $sizing))
            ->assertOk()
            ->assertDontSee('name="sizing_type"', false)
            ->assertSee(__('Video Conference'));

        $this->actingAs($u)
            ->put(route('teknisi.sizing-projects.update', $sizing), [
                'project_id' => $project->id,
                'status' => 'draft',
                'quantity' => 1,
            ])
            ->assertRedirect(route('teknisi.sizing-projects.show', $sizing));

        $this->assertDatabaseHas('sizing_projects', [
            'id' => $sizing->id,
            'sizing_type' => 'video_conference',
        ]);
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
        $this->assertSame('electric', $sizing->sizing_type);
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
