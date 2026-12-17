<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\TechnicalRequest;
use App\Models\TechnicianSchedule;
use App\Models\User;
use App\Notifications\TechnicalRequestCreatedNotification;
use App\Notifications\TechnicalRequestReviewedNotification;
use App\Notifications\SurveyCreatedNotification;
use App\Services\Project\FieldJobWorkflowService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Form Request Engineering/Price: Purpose (pengganti Problem Description)
 * dan Location (alamat / link Maps). Jam target opsional diisi PIC Engineer
 * saat menugaskan engineer; tanggal dan jadwal otomatis tidak dipakai lagi.
 */
class TechnicalRequestFormTest extends TestCase
{
    use RefreshDatabase;

    private bool $seeded = false;

    private function userWithRole(string $role): User
    {
        if (! $this->seeded) {
            $this->seed(RoleAndPermissionSeeder::class);
            $this->seeded = true;
        }
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeLead(User $sales, string $address = 'Jl. Customer 1'): Lead
    {
        return Lead::create([
            'customer_id' => Customer::create(['name' => 'PT Form '.uniqid(), 'address' => $address])->id,
            'assigned_to' => $sales->id,
            'status' => 'warm',
        ]);
    }

    private function makeRequest(User $sales, Lead $lead, array $overrides = []): TechnicalRequest
    {
        return TechnicalRequest::create(array_merge([
            'lead_id' => $lead->id,
            'requested_by' => $sales->id,
            'request_type' => 'survey',
            'title' => 'Survey Lokasi',
            'priority' => 'normal',
            'status' => 'accepted',
        ], $overrides));
    }

    public function test_form_has_no_priority_and_offers_pic_for_installation(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);

        $html = $this->actingAs($sales)
            ->get(route('sales.technical-requests.create', ['lead_id' => $lead->id]))
            ->assertOk()->getContent();

        // Priority tidak lagi ditanyakan.
        $this->assertStringNotContainsString('name="priority"', $html);
        // PIC Contact tersedia (ditampilkan hanya untuk tipe Instalasi).
        $this->assertStringContainsString('name="pic_contact_name"', $html);
        $this->assertStringContainsString('name="pic_contact_phone"', $html);
        $this->assertStringContainsString("type === 'installation'", $html);
    }

    public function test_store_keeps_pic_only_for_installation_type(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);

        $this->actingAs($sales)->post(route('sales.technical-requests.store'), [
            'lead_id' => $lead->id,
            'request_type' => 'installation',
            'title' => 'Instalasi CCTV',
            'purpose' => 'Pasang 8 titik',
            'location' => 'Jl. Instalasi No. 2',
            'pic_contact_name' => 'Budi',
            'pic_contact_phone' => '08123456789',
        ])->assertRedirect();

        $request = TechnicalRequest::where('title', 'Instalasi CCTV')->firstOrFail();
        $this->assertSame('Budi', $request->pic_contact_name);
        $this->assertSame('08123456789', $request->pic_contact_phone);
        $this->assertSame('normal', $request->priority);

        $this->actingAs($sales)->post(route('sales.technical-requests.store'), [
            'lead_id' => $lead->id,
            'request_type' => 'survey',
            'title' => 'Survey tanpa PIC',
            'location' => 'Jl. Survey No. 3',
            'pic_contact_name' => 'Tidak Dipakai',
            'pic_contact_phone' => '0800',
        ])->assertRedirect();

        $survey = TechnicalRequest::where('title', 'Survey tanpa PIC')->firstOrFail();
        $this->assertNull($survey->pic_contact_name);
        $this->assertNull($survey->pic_contact_phone);
    }

    public function test_engineer_created_notification_opens_teknisi_menu_for_lead_technician(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, ['status' => 'waiting_lead']);

        $leadTech->notify(new TechnicalRequestCreatedNotification($request));
        $items = collect(\App\Http\Controllers\NotificationController::itemsFor($leadTech))->keyBy('type');

        $this->assertSame(
            route('teknisi.technical-requests.show', $request, false),
            $items['technical_request_created']['url']
        );
    }

    public function test_teknisi_detail_route_for_engineer_renders(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'status' => 'waiting_lead',
            'purpose' => 'Check access requirements',
        ]);

        $html = $this->actingAs($leadTech)
            ->get(route('teknisi.technical-requests.show', $request))
            ->assertOk()->getContent();

        $this->assertStringContainsString(__('Request details'), $html);
        $this->assertStringContainsString(__('Work details'), $html);
        $this->assertStringContainsString(e($sales->name), $html);
        $this->assertStringContainsString(strtoupper(substr($sales->name, 0, 1)), $html);
        $this->assertStringContainsString(__('Not assigned yet'), $html);
        $this->assertStringContainsString('Check access requirements', $html);
    }

    public function test_keterangan_disimpan_sebagai_riwayat_tanpa_menimpa_catatan_lama(): void
    {
        $sales = $this->userWithRole('sales');
        $technician = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'status' => 'assigned',
            'assigned_technician_id' => $technician->id,
        ]);

        $this->actingAs($technician)
            ->post(route('sales.technical-requests.result', $request), [
                'technical_result' => 'Catatan pertama: kabel sudah dicek.',
            ])
            ->assertRedirect();

        $this->actingAs($technician)
            ->post(route('sales.technical-requests.result', $request), [
                'technical_result' => 'Catatan kedua: perangkat sudah diuji.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('technical_request_notes', [
            'technical_request_id' => $request->id,
            'user_id' => $technician->id,
            'body' => 'Catatan pertama: kabel sudah dicek.',
        ]);
        $this->assertDatabaseHas('technical_request_notes', [
            'technical_request_id' => $request->id,
            'user_id' => $technician->id,
            'body' => 'Catatan kedua: perangkat sudah diuji.',
        ]);
        $this->assertSame(2, $request->resultNotes()->count());
        $this->assertSame('Catatan kedua: perangkat sudah diuji.', $request->fresh()->technical_result);

        $html = $this->actingAs($technician)
            ->get(route('sales.technical-requests.show', $request))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Catatan pertama: kabel sudah dicek.', $html);
        $this->assertStringContainsString('Catatan kedua: perangkat sudah diuji.', $html);
        $this->assertStringContainsString($technician->name, $html);
    }

    public function test_keterangan_bisa_diubah_dan_dihapus_serta_technical_result_tetap_terbaru(): void
    {
        $sales = $this->userWithRole('sales');
        $technician = $this->userWithRole('technician');
        $other = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'status' => 'assigned',
            'assigned_technician_id' => $technician->id,
        ]);

        $this->actingAs($technician)->post(route('sales.technical-requests.result', $request), [
            'technical_result' => 'Catatan pertama.',
        ])->assertRedirect();
        $this->actingAs($technician)->post(route('sales.technical-requests.result', $request), [
            'technical_result' => 'Catatan kedua.',
        ])->assertRedirect();

        $notes = $request->resultNotes()->get();
        $first = $notes->last();
        $latest = $notes->first();

        // Penulis boleh mengubah catatannya.
        $this->actingAs($technician)
            ->patch(route('sales.technical-requests.notes.update', [$request, $first]), [
                'body' => 'Catatan pertama (diperbarui).',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('technical_request_notes', [
            'id' => $first->id,
            'body' => 'Catatan pertama (diperbarui).',
        ]);

        // Teknisi lain tidak boleh menyentuh catatan ini.
        $this->actingAs($other)
            ->patch(route('sales.technical-requests.notes.update', [$request, $latest]), [
                'body' => 'Coba ubah.',
            ])
            ->assertForbidden();

        // Hapus catatan terbaru: technical_result turun ke catatan sebelumnya.
        $this->actingAs($technician)
            ->delete(route('sales.technical-requests.notes.destroy', [$request, $latest]))
            ->assertRedirect();

        $this->assertDatabaseMissing('technical_request_notes', ['id' => $latest->id]);
        $this->assertSame('Catatan pertama (diperbarui).', $request->fresh()->technical_result);
        $this->assertSame(1, $request->resultNotes()->count());
    }

    public function test_engineer_creator_is_not_notified_about_own_request(): void
    {
        Notification::fake();

        $admin = $this->userWithRole('super-admin');
        $admin->assignRole('lead-technician');
        $otherTech = $this->userWithRole('lead-technician');
        $lead = $this->makeLead($admin);

        $this->actingAs($admin)->post(route('sales.technical-requests.store'), [
            'lead_id' => $lead->id,
            'request_type' => 'survey',
            'title' => 'Survey Sendiri',
            'location' => 'Jl. Survey Sendiri No. 4',
        ])->assertRedirect();

        Notification::assertNotSentTo($admin, TechnicalRequestCreatedNotification::class);
        Notification::assertSentTo($otherTech, TechnicalRequestCreatedNotification::class);
    }

    public function test_responder_is_not_notified_for_own_action_on_engineer_request(): void
    {
        Notification::fake();

        $admin = $this->userWithRole('super-admin');
        $lead = $this->makeLead($admin);
        $request = $this->makeRequest($admin, $lead, [
            'request_type' => 'consultation',
            'status' => 'in_progress',
            'technical_result' => 'Sudah selesai.',
        ]);

        $this->actingAs($admin)->post(route('sales.technical-requests.complete', $request))
            ->assertRedirect();

        Notification::assertNotSentTo($admin, \App\Notifications\TechnicalWorkCompletedNotification::class);
    }

    public function test_assign_sends_single_forward_notification_and_no_survey_duplicate(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, ['status' => 'accepted']);

        $this->actingAs($leadTech)->post(route('sales.technical-requests.assign', $request), [
            'technician_id' => $tech->id,
        ])->assertRedirect();

        // Satu aksi assign → tepat satu notifikasi "Forwarded to technician".
        $sent = Notification::sent($sales, TechnicalRequestReviewedNotification::class);
        $this->assertCount(1, $sent);
        $this->assertSame('assigned', $sent->first()->decision);
        Notification::assertNotSentTo($sales, SurveyCreatedNotification::class);

        // Survey tetap dibuat untuk tim teknisi.
        $this->assertNotNull($request->fresh()->survey);
    }

    public function test_form_uses_purpose_and_location_and_drops_legacy_fields(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);

        $html = $this->actingAs($sales)
            ->get(route('sales.technical-requests.create', ['lead_id' => $lead->id]))
            ->assertOk()->getContent();

        $this->assertStringContainsString('name="purpose"', $html);
        $this->assertStringContainsString('name="location"', $html);
        $this->assertStringContainsString('id="tr-location"', $html);
        $this->assertStringContainsString('data-location-autocomplete', $html);

        // Target Date kini diisi Lead Teknisi saat menugaskan engineer.
        $this->assertStringNotContainsString('name="target_date"', $html);
        $this->assertStringNotContainsString('name="target_time"', $html);

        $this->assertStringNotContainsString('name="requirement"', $html);
        $this->assertStringNotContainsString('name="problem_description"', $html);
        $this->assertStringNotContainsString('name="scope"', $html);
    }

    public function test_store_persists_purpose_and_location_without_target_date(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);

        $this->actingAs($sales)->post(route('sales.technical-requests.store'), [
            'lead_id' => $lead->id,
            'request_type' => 'survey',
            'title' => 'Survey Lokasi',
            'priority' => 'normal',
            'purpose' => 'Customer minta survey CCTV',
            'location' => 'Jl. Merdeka No. 1',
            // Tanggal target diabaikan: Sales tidak lagi menjadwalkan.
            'target_date' => now()->addDay()->toDateString(),
            'target_time' => '14:30',
        ])->assertRedirect();

        $request = TechnicalRequest::where('title', 'Survey Lokasi')->firstOrFail();
        $this->assertSame('Customer minta survey CCTV', $request->purpose);
        $this->assertSame('Jl. Merdeka No. 1', $request->location);
        $this->assertNull($request->target_date);
        $this->assertNull($request->target_time);
    }

    public function test_location_is_required_for_survey_and_installation_only(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);

        foreach (['survey', 'installation'] as $type) {
            $this->actingAs($sales)->post(route('sales.technical-requests.store'), [
                'lead_id' => $lead->id,
                'request_type' => $type,
                'title' => 'Tanpa lokasi '.$type,
            ])->assertSessionHasErrors('location');
        }

        $this->actingAs($sales)->post(route('sales.technical-requests.store'), [
            'lead_id' => $lead->id,
            'request_type' => 'consultation',
            'title' => 'Konsultasi tanpa lokasi',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('technical_requests', ['title' => 'Konsultasi tanpa lokasi']);
    }

    public function test_assign_saves_optional_time_without_creating_schedule(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, ['status' => 'accepted']);

        $this->assertNull($request->target_date);

        $this->actingAs($leadTech)->post(route('sales.technical-requests.assign', $request), [
            'technician_id' => $tech->id,
            'target_time' => '14:30',
            // Tanggal lama tetap diabaikan: penjadwalan manual di menu Schedule.
            'target_date' => '2026-12-01',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertNull($request->target_date);
        $this->assertSame('14:30', substr((string) $request->target_time, 0, 5));
        $this->assertSame(0, TechnicianSchedule::where('technical_request_id', $request->id)->count());
    }

    public function test_assign_works_without_target_date_and_time(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, ['status' => 'accepted']);

        $this->actingAs($leadTech)->post(route('sales.technical-requests.assign', $request), [
            'technician_id' => $tech->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertSame('assigned', $request->status);
        $this->assertSame($tech->id, (int) $request->assigned_technician_id);
        $this->assertNull($request->target_date);
        $this->assertNull($request->target_time);
        $this->assertSame(0, TechnicianSchedule::where('technical_request_id', $request->id)->count());
    }

    public function test_workflow_has_no_scheduled_step(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);

        $survey = $this->makeRequest($sales, $lead, ['request_type' => 'survey']);
        $installation = $this->makeRequest($sales, $lead, ['request_type' => 'installation']);
        $consultation = $this->makeRequest($sales, $lead, ['request_type' => 'consultation']);

        $this->assertSame(['survey', 'result'], array_column(app(FieldJobWorkflowService::class)->evaluate($survey)['steps'], 'key'));
        $this->assertSame(['installation', 'result', 'bast'], array_column(app(FieldJobWorkflowService::class)->evaluate($installation)['steps'], 'key'));
        $this->assertSame(['work', 'result'], array_column(app(FieldJobWorkflowService::class)->evaluate($consultation)['steps'], 'key'));
    }

    public function test_survey_inherits_purpose_and_request_location(): void
    {
        Storage::fake('private');
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'purpose' => 'Butuh hitung titik CCTV',
            'location' => 'Gudang Blok C',
        ]);

        $this->actingAs($leadTech)->post(
            route('sales.technical-requests.assign', $request),
            ['technician_id' => $tech->id]
        )->assertRedirect();

        $survey = $request->fresh()->survey;
        $this->assertNotNull($survey);
        $this->assertSame('Butuh hitung titik CCTV', $survey->sales_request);
        $this->assertSame('Gudang Blok C', $survey->location);
    }

    public function test_survey_falls_back_to_customer_address_when_location_empty(): void
    {
        Storage::fake('private');
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales, 'Jl. Customer 1');
        $request = $this->makeRequest($sales, $lead, ['purpose' => 'Konsultasi jaringan']);

        $this->actingAs($leadTech)->post(
            route('sales.technical-requests.assign', $request),
            ['technician_id' => $tech->id]
        )->assertRedirect();

        $survey = $request->fresh()->survey;
        $this->assertSame('Konsultasi jaringan', $survey->sales_request);
        $this->assertSame('Jl. Customer 1', $survey->location);
    }

    public function test_legacy_request_fields_still_visible_on_detail(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'status' => 'waiting_lead',
            'requirement' => 'Butuh internet stabil',
            'problem_description' => 'Sering putus',
            'scope' => 'Lantai 1-2',
        ]);

        $html = $this->actingAs($sales)
            ->get(route('sales.technical-requests.show', $request))
            ->assertOk()->getContent();

        $this->assertStringContainsString('Requirement', $html);
        $this->assertStringContainsString('Butuh internet stabil', $html);
        $this->assertStringContainsString('Sering putus', $html);
        $this->assertStringContainsString('Lantai 1-2', $html);
    }

    public function test_detail_shows_purpose_location_and_time_without_target_date(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'status' => 'waiting_lead',
            'purpose' => 'Pasang CCTV 8 titik',
            'location' => 'Gudang Blok C',
            'target_date' => '2026-11-02',
            'target_time' => '09:15',
        ]);

        $html = $this->actingAs($sales)
            ->get(route('sales.technical-requests.show', $request))
            ->assertOk()->getContent();

        $this->assertStringContainsString('Pasang CCTV 8 titik', $html);
        $this->assertStringContainsString('Gudang Blok C', $html);
        $this->assertStringContainsString('09:15', $html);
        $this->assertStringNotContainsString('2026-11-02', $html);
        $this->assertStringNotContainsString('02 Nov 2026', $html);
    }
    public function test_progress_upload_accepts_multiple_files_and_sets_status_in_progress(): void
    {
        Storage::fake('private');

        $sales = $this->userWithRole('sales');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'status' => 'assigned',
            'assigned_technician_id' => $tech->id,
        ]);

        $files = [
            UploadedFile::fake()->image('foto-depan.jpg', 640, 480)->size(300),
            UploadedFile::fake()->create('laporan.pdf', 400, 'application/pdf'),
        ];

        $this->actingAs($tech)
            ->post(route('sales.technical-requests.progress', $request), ['files' => $files])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $request->refresh();

        $this->assertSame('in_progress', $request->status);
        $this->assertCount(2, $request->progressFiles);
        $this->assertDatabaseHas('technical_request_progress_files', [
            'technical_request_id' => $request->id,
            'file_name' => 'laporan.pdf',
            'uploaded_by' => $tech->id,
        ]);

        foreach ($request->progressFiles as $file) {
            Storage::disk('private')->assertExists($file->file_path);
        }
    }

    public function test_progress_upload_requires_at_least_one_file(): void
    {
        Storage::fake('private');

        $sales = $this->userWithRole('sales');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'status' => 'assigned',
            'assigned_technician_id' => $tech->id,
        ]);

        $this->actingAs($tech)
            ->post(route('sales.technical-requests.progress', $request), [])
            ->assertSessionHasErrors('files');

        $this->assertSame(0, $request->progressFiles()->count());
    }

    public function test_progress_files_can_be_previewed_and_downloaded_by_authorized_viewer(): void
    {
        Storage::fake('private');

        $sales = $this->userWithRole('sales');
        $otherSales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead);

        $file = $request->progressFiles()->create([
            'uploaded_by' => $sales->id,
            'file_path' => 'tech-requests/'.$request->id.'/progress/bukti.pdf',
            'file_name' => 'bukti.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1200,
        ]);
        Storage::disk('private')->put($file->file_path, 'dummy');

        $this->actingAs($sales)
            ->get(route('sales.technical-requests.progress-file', [$request, $file]))
            ->assertOk();

        $this->actingAs($sales)
            ->get(route('sales.technical-requests.progress-file.preview', [$request, $file]))
            ->assertOk();

        $this->actingAs($otherSales)
            ->get(route('sales.technical-requests.progress-file', [$request, $file]))
            ->assertForbidden();
    }

    public function test_store_rejects_legacy_estimate_request_type(): void
    {
        $sales = $this->userWithRole('sales');
        $lead = $this->makeLead($sales);

        $this->actingAs($sales)->post(route('sales.technical-requests.store'), [
            'lead_id' => $lead->id,
            'request_type' => 'estimate',
            'title' => 'Minta Estimasi Harga',
            'location' => 'Jl. Estimasi',
        ])->assertSessionHasErrors('request_type');

        $this->assertDatabaseMissing('technical_requests', [
            'lead_id' => $lead->id,
            'title' => 'Minta Estimasi Harga',
        ]);
    }
}
