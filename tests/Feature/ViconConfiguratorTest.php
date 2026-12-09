<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\SizingProject;
use App\Models\WorkType;
use App\Services\ViconRoomPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViconConfiguratorTest extends TestCase
{
    use RefreshDatabase;

    private function makeProject(): Project
    {
        $customer = Customer::firstOrCreate(['name' => 'PT Vicon']);
        $workType = WorkType::firstOrCreate(['name' => 'Instalasi']);

        return Project::withoutEvents(fn () => Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'project_name' => 'Project Vicon',
        ]));
    }

    private function room(array $overrides = []): array
    {
        return array_merge([
            'room_type' => 'small',
            'length_m' => 6,
            'width_m' => 4,
            'ceiling_m' => 3,
            'seats' => 6,
            'usage' => 'hybrid',
            'platform' => 'teams',
            'content_sharing' => 1,
            'dual_display' => 0,
        ], $overrides);
    }

    public function test_technician_can_open_the_configurator(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $response = $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.vicon'))
            ->assertOk()
            ->assertSee(__('Video Conference Room Configurator'))
            ->assertSee(__('What size room are you setting up?'))
            ->assertSee(__('Phone Booth'))
            ->assertSee(__('Up to 12'))
            ->assertSee(__('More than 20'))
            ->assertSee(route('teknisi.sizing-projects.index', ['type' => 'video_conference']), false)
            ->assertSee('data-vicon-card', false)
            ->assertSee('data-vicon-card-img', false)
            ->assertSee('data-device-choice="separate"', false)
            ->assertSee('data-device-guidance', false)
            ->assertSee('data-auto-animate', false)
            ->assertSee('aria-label="'.__('Back').'"', false)
            ->assertSee('sm:h-[26rem]', false)
            ->assertSee('7 × 5 m', false)
            ->assertDontSee('name="length_m"', false)
            ->assertDontSee('name="width_m"', false)
            ->assertDontSee('name="seats"', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<label[^>]*data-device-choice="separate"[^>]*\bhidden\b/s',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<p[^>]*data-device-guidance[^>]*\bhidden\b/s',
            $html,
        );
        $this->assertStringContainsString('.vicon-opt[hidden]', $html);
        $this->assertSame(6, substr_count($html, 'class="vicon-size-card"'));
    }

    public function test_configurator_uses_the_theme_accent_instead_of_a_fixed_purple(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $html = $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.vicon'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('text-violet-600', $html);
        $this->assertStringNotContainsString('bg-violet-500', $html);
        $this->assertStringNotContainsString('#7c3aed', $html);
        $this->assertStringContainsString('rgb(var(--accent-500))', $html);
        $this->assertStringContainsString('text-accent-600', $html);

        $colors = ViconRoomPlanner::roomColors();
        $this->assertCount(6, array_unique($colors));
        foreach (['#6d28d9', '#7c3aed', '#8b5cf6', '#4c1d95'] as $purple) {
            $this->assertNotContains($purple, $colors, $purple);
        }
    }

    public function test_video_conference_tab_links_to_the_configurator(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.index', ['type' => 'video_conference']))
            ->assertOk()
            ->assertSee(__('Configure Room'))
            ->assertSee(route('teknisi.sizing-projects.vicon'), false);
    }

    public function test_room_type_provides_standard_dimensions(): void
    {
        $plan = app(ViconRoomPlanner::class)->plan($this->room([
            'room_type' => 'medium',
            'length_m' => null,
            'width_m' => null,
        ]));

        $this->assertSame(7.0, $plan['room']['length_m']);
        $this->assertSame(5.0, $plan['room']['width_m']);
        $this->assertSame(35.0, $plan['room']['area_m2']);
        $this->assertSame('#b07a6a', $plan['room']['wall_color']);
    }

    public function test_room_type_provides_default_seats(): void
    {
        $plan = app(ViconRoomPlanner::class)->plan([
            'room_type' => 'large',
            'usage' => 'hybrid',
            'platform' => 'teams',
            'content_sharing' => 1,
        ]);

        $this->assertSame(20, $plan['room']['seats']);
        $this->assertSame(9.0, $plan['room']['length_m']);
        $this->assertSame(6.0, $plan['room']['width_m']);
    }

    public function test_alternative_room_defaults_to_more_than_twenty_seats_and_standard_dimensions(): void
    {
        $plan = app(ViconRoomPlanner::class)->plan([
            'room_type' => 'alternative',
            'usage' => 'hybrid',
            'platform' => 'teams',
            'content_sharing' => 1,
        ]);

        $this->assertSame(24, $plan['room']['seats']);
        $this->assertSame(12.0, $plan['room']['length_m']);
        $this->assertSame(8.0, $plan['room']['width_m']);
    }

    public function test_saving_uses_the_room_type_standard_size(): void
    {
        $u = $this->makeUserWithRole([], 'lead-technician');
        $project = $this->makeProject();

        $payload = $this->room([
            'project_id' => $project->id,
            'room_type' => 'medium',
        ]);
        unset($payload['length_m'], $payload['width_m'], $payload['seats']);

        $this->actingAs($u)
            ->post(route('teknisi.sizing-projects.vicon.store'), $payload)
            ->assertRedirect();

        $sizing = SizingProject::firstOrFail();

        $this->assertEquals(7, $sizing->simulation_data['room']['length_m']);
        $this->assertEquals(5, $sizing->simulation_data['room']['width_m']);
        $this->assertSame(12, $sizing->quantity);
    }

    public function test_small_room_gets_a_video_bar_and_one_display(): void
    {
        $plan = app(ViconRoomPlanner::class)->plan($this->room());

        $this->assertStringContainsString(__('All-in-one video bar (4K, wide angle)'), $plan['camera']['type']);
        $this->assertSame(1, $plan['camera']['qty']);
        $this->assertSame(0, $plan['audio']['mic_qty']);
        $this->assertSame(0, $plan['audio']['speaker_qty']);
        $this->assertSame(1, $plan['display']['qty']);
        $this->assertGreaterThanOrEqual(50, $plan['display']['size_in']);
        $this->assertSame(6, $plan['room']['seats']);
    }

    public function test_medium_room_gets_ptz_and_table_microphones(): void
    {
        $plan = app(ViconRoomPlanner::class)->plan($this->room([
            'room_type' => 'medium',
            'length_m' => 7,
            'width_m' => 5,
            'seats' => 12,
        ]));

        $this->assertStringContainsString(__('PTZ camera (4K, 12x optical zoom, 70°-80° FOV)'), $plan['camera']['type']);
        $this->assertSame(1, $plan['camera']['qty']);
        $this->assertSame(2, $plan['audio']['mic_qty']);
        $this->assertSame(2, $plan['audio']['speaker_qty']);
        $this->assertSame('table', $plan['audio']['mic_placement']);
        $this->assertCount(3, $plan['notes']);
        $this->assertSame(1, $plan['compute']['appliance_qty']);
        $this->assertSame(1, $plan['compute']['controller_qty']);
        $this->assertStringContainsString(
            __('Mount one PTZ camera centered below the main display, 1.2-1.5 m above the floor. Use at least 12x optical zoom and 70°-80° field of view.'),
            $plan['camera']['note'],
        );
        $this->assertContains(__('PTZ wall mount bracket'), array_column($plan['bom'], 'item'));
        $this->assertContains(__('HDMI/USB cable (up to 10 m)'), array_column($plan['bom'], 'item'));
        $this->assertNotContains(__('HDMI/USB extender over Cat6 when run exceeds 10 m'), array_column($plan['bom'], 'item'));
        $this->assertContains(
            __('Use an extender over Cat6 when the cable run is longer than 10 m.'),
            array_column($plan['bom'], 'note'),
        );
    }

    public function test_small_rooms_resolve_to_video_bar_even_if_ptz_is_requested(): void
    {
        foreach (['phone_booth', 'huddle', 'small'] as $roomType) {
            $plan = app(ViconRoomPlanner::class)->plan($this->room([
                'room_type' => $roomType,
                'device_type' => 'separate',
            ]));

            $this->assertSame('bar', $plan['device']['type'], $roomType);
            $this->assertSame('bar', $plan['device']['resolved'], $roomType);
            $this->assertStringContainsString(__('All-in-one video bar (4K, wide angle)'), $plan['camera']['type'], $roomType);
            $this->assertSame(0, $plan['audio']['mic_qty'], $roomType);
            $this->assertNotNull($plan['device']['note'], $roomType);
            $this->assertTrue(array_is_list($plan['notes']), $roomType);
        }
    }

    public function test_device_choice_can_force_a_video_bar_in_a_large_room(): void
    {
        $plan = app(ViconRoomPlanner::class)->plan($this->room([
            'room_type' => 'large',
            'length_m' => 9,
            'width_m' => 6,
            'seats' => 20,
            'device_type' => 'bar',
        ]));

        $this->assertSame('bar', $plan['device']['type']);
        $this->assertSame('bar', $plan['device']['resolved']);
        $this->assertStringContainsString(__('All-in-one video bar (4K, wide angle)'), $plan['camera']['type']);
        $this->assertSame(0, $plan['audio']['mic_qty']);
        $this->assertNotNull($plan['device']['note']);
    }

    public function test_large_room_gets_tracking_ptz_dsp_and_installation_cables(): void
    {
        $plan = app(ViconRoomPlanner::class)->plan($this->room([
            'room_type' => 'large',
            'length_m' => 9,
            'width_m' => 6,
            'seats' => 20,
        ]));

        $items = array_column($plan['bom'], 'item');

        $this->assertStringContainsString(__('PTZ camera (4K, 12x-20x optical zoom, auto/voice tracking)'), $plan['camera']['type']);
        $this->assertSame(1, $plan['camera']['qty']);
        $this->assertSame(3, $plan['audio']['mic_qty']);
        $this->assertSame(2, $plan['audio']['speaker_qty']);
        $this->assertSame(1, $plan['audio']['dsp_qty']);
        $this->assertCount(3, $plan['notes']);
        $this->assertContains(__('Audio DSP'), $items);
        $this->assertContains(__('Cat6 cable (PoE+ and VISCA over IP)'), $items);
        $this->assertContains(__('HDMI/SDI cable and extender if required'), $items);
    }

    public function test_medium_room_only_adds_cat6_extender_when_the_run_exceeds_ten_metres(): void
    {
        $plan = app(ViconRoomPlanner::class)->plan($this->room([
            'room_type' => 'medium',
            'length_m' => 11,
            'width_m' => 5,
            'seats' => 12,
        ]));

        $this->assertContains(
            __('HDMI/USB extender over Cat6 when run exceeds 10 m'),
            array_column($plan['bom'], 'item'),
        );
    }

    public function test_large_alternative_room_gets_ceiling_audio_and_second_camera(): void
    {
        $plan = app(ViconRoomPlanner::class)->plan($this->room([
            'room_type' => 'alternative',
            'length_m' => 12,
            'width_m' => 8,
            'seats' => 24,
            'usage' => 'everyone',
            'platform' => 'byod',
        ]));

        $items = array_column($plan['bom'], 'item');

        $this->assertStringContainsString(__('PTZ camera (4K, 20x-30x optical zoom)'), $plan['camera']['type']);
        $this->assertSame(2, $plan['camera']['qty']);
        $this->assertStringContainsString(__('Ceiling microphone array (auto-mix)'), $plan['audio']['mic_type']);
        $this->assertSame(2, $plan['audio']['mic_qty']);
        $this->assertSame('ceiling', $plan['audio']['mic_placement']);
        $this->assertSame(4, $plan['audio']['speaker_qty']);
        $this->assertCount(3, $plan['notes']);
        $this->assertSame(2, $plan['network']['drops']);
        $this->assertSame(20, $plan['network']['bandwidth_mbps']);
        $this->assertSame(1, $plan['compute']['hub_qty']);
        $this->assertSame(0, $plan['compute']['appliance_qty']);
        $this->assertContains(__('PTZ joystick controller'), $items);
        $this->assertContains(__('Video switcher / matrix'), $items);
        $this->assertContains(__('Power amplifier'), $items);
        $this->assertContains(__('Protective cable conduit'), $items);
        $this->assertContains(__('SDI cable for runs over 15 m'), $items);
    }

    public function test_saved_alternative_room_preserves_two_ptz_cameras_and_ceiling_mics(): void
    {
        $u = $this->makeUserWithRole([], 'lead-technician');
        $project = $this->makeProject();
        $payload = $this->room([
            'project_id' => $project->id,
            'room_type' => 'alternative',
            'device_type' => 'auto',
        ]);
        unset($payload['length_m'], $payload['width_m'], $payload['seats']);

        $this->actingAs($u)
            ->post(route('teknisi.sizing-projects.vicon.store'), $payload)
            ->assertRedirect();

        $sizing = SizingProject::firstOrFail();
        $this->assertSame(2, $sizing->simulation_data['camera']['qty']);
        $this->assertSame('ceiling', $sizing->simulation_data['audio']['mic_placement']);
        $this->assertSame(4, $sizing->simulation_data['audio']['speaker_qty']);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.show', $sizing))
            ->assertOk()
            ->assertSee('data-device="separate"', false)
            ->assertSee('data-room-type="alternative"', false)
            ->assertSee('data-mic-mode="ceiling"', false)
            ->assertSee('data-speakers="4"', false);
    }

    public function test_legacy_alternative_result_infers_ceiling_array_location(): void
    {
        $u = $this->makeUserWithRole([], 'lead-technician');
        $project = $this->makeProject();
        $plan = app(ViconRoomPlanner::class)->plan($this->room([
            'room_type' => 'alternative',
            'length_m' => 12,
            'width_m' => 8,
            'seats' => 24,
        ]));
        unset($plan['audio']['mic_placement'], $plan['device']);
        $sizing = SizingProject::create([
            'project_id' => $project->id,
            'technician_user_id' => $u->id,
            'status' => 'draft',
            'sizing_type' => 'video_conference',
            'simulation_type' => 'vicon',
            'simulation_data' => $plan,
            'recommendation' => $plan['summary'],
            'quantity' => 24,
        ]);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.show', $sizing))
            ->assertOk()
            ->assertSee('data-mic-mode="ceiling"', false);
    }

    public function test_preview_returns_a_plan_as_json(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $this->actingAs($u)
            ->postJson(route('teknisi.sizing-projects.vicon.preview'), $this->room())
            ->assertOk()
            ->assertJsonPath('room.seats', 6)
            ->assertJsonStructure([
                'room' => ['type_label', 'area_m2', 'seats'],
                'display' => ['size_in', 'qty'],
                'camera' => ['type', 'qty'],
                'audio' => ['mic_type', 'mic_qty'],
                'compute' => ['platform_label'],
                'network' => ['drops', 'bandwidth_mbps'],
                'bom',
                'notes',
                'summary',
            ]);
    }

    public function test_preview_rejects_invalid_dimensions(): void
    {
        $u = $this->makeUserWithRole([], 'technician');

        $this->actingAs($u)
            ->postJson(route('teknisi.sizing-projects.vicon.preview'), $this->room(['length_m' => 1]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('length_m');
    }

    public function test_lead_technician_can_save_the_result_to_sizing(): void
    {
        $u = $this->makeUserWithRole([], 'lead-technician');
        $project = $this->makeProject();

        $this->actingAs($u)
            ->post(route('teknisi.sizing-projects.vicon.store'), $this->room([
                'project_id' => $project->id,
            ]))
            ->assertRedirect();

        $sizing = SizingProject::firstOrFail();

        $this->assertSame('video_conference', $sizing->sizing_type);
        $this->assertSame('vicon', $sizing->simulation_type);
        $this->assertSame(6, $sizing->quantity);
        $this->assertSame('draft', $sizing->status);
        $this->assertNotEmpty($sizing->simulation_data['bom']);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.show', $sizing))
            ->assertOk()
            ->assertSee(__('Equipment details'))
            ->assertSee(__('Room notes'))
            ->assertSee(__('Video Conference'));
    }

    public function test_saved_byod_room_asks_the_3d_preview_for_a_laptop(): void
    {
        $u = $this->makeUserWithRole([], 'lead-technician');
        $project = $this->makeProject();

        $this->actingAs($u)
            ->post(route('teknisi.sizing-projects.vicon.store'), $this->room([
                'project_id' => $project->id,
                'platform' => 'byod',
            ]))
            ->assertRedirect();

        $sizing = SizingProject::firstOrFail();
        $this->assertSame('byod', $sizing->simulation_data['compute']['platform']);

        $this->actingAs($u)
            ->get(route('teknisi.sizing-projects.show', $sizing))
            ->assertOk()
            ->assertSee('data-platform="byod"', false);
    }

    public function test_saving_requires_a_project(): void
    {
        $u = $this->makeUserWithRole([], 'lead-technician');

        $this->actingAs($u)
            ->post(route('teknisi.sizing-projects.vicon.store'), $this->room())
            ->assertSessionHasErrors('project_id');

        $this->assertDatabaseCount('sizing_projects', 0);
    }

    public function test_read_only_technician_cannot_save(): void
    {
        $u = $this->makeUserWithRole([], 'prakerin-technician');
        $project = $this->makeProject();

        $this->actingAs($u)
            ->post(route('teknisi.sizing-projects.vicon.store'), $this->room([
                'project_id' => $project->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseCount('sizing_projects', 0);
    }
}
