<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DocumentCategory;
use App\Models\Instalasi;
use App\Models\Lead;
use App\Models\ProjectDocument;
use App\Models\TechnicalRequest;
use App\Models\TechnicianSchedule;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TechnicianTaskTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeLead(User $sales, array $customerOverrides = []): Lead
    {
        $customer = Customer::create(array_merge([
            'name' => 'PT Tugas '.uniqid(),
            'company' => 'Tridaya Group',
            'address' => 'Jl. Customer No. 10',
            'contact_person' => 'Pak Andi',
            'phone' => '081298765432',
        ], $customerOverrides));

        return Lead::create([
            'customer_id' => $customer->id,
            'assigned_to' => $sales->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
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
            'status' => 'assigned',
            'target_date' => '2026-12-01',
            'target_time' => '09:00',
        ], $overrides));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_engineer_sees_every_task_but_not_price_estimates(): void
    {
        $sales = $this->userWithRole('sales');
        $techA = $this->userWithRole('technician');
        $techB = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);

        $ownTask = $this->makeRequest($sales, $lead, [
            'title' => 'Survey Milik A',
            'assigned_technician_id' => $techA->id,
            'location' => 'Gudang Blok A',
        ]);
        $otherTask = $this->makeRequest($sales, $lead, [
            'title' => 'Survey Milik B',
            'assigned_technician_id' => $techB->id,
        ]);
        $estimate = $this->makeRequest($sales, $lead, [
            'title' => 'Estimasi Harga A',
            'request_type' => 'estimate',
            'assigned_technician_id' => $techA->id,
        ]);

        $html = $this->actingAs($techA)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString($ownTask->title, $html);
        $this->assertStringContainsString($otherTask->title, $html);
        $this->assertStringContainsString($lead->customer->name, $html);
        $this->assertStringContainsString('Gudang Blok A', $html);
        $this->assertStringContainsString(TechnicalRequest::statusLabel('assigned'), $html);
        $this->assertStringNotContainsString($estimate->title, $html);

        // Tombol cepat "My work" menyaring hanya tugas milik engineer ini.
        $mine = $this->actingAs($techA)
            ->get(route('teknisi.work.index', ['scope' => 'mine']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($ownTask->title, $mine);
        $this->assertStringNotContainsString($otherTask->title, $mine);
    }

    public function test_other_technician_can_view_task_but_cannot_work_on_it(): void
    {
        Storage::fake('private');

        $sales = $this->userWithRole('sales');
        $techA = $this->userWithRole('technician');
        $techB = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'assigned_technician_id' => $techA->id,
            'attachment_path' => 'tech-requests/1/berkas.pdf',
        ]);
        Storage::disk('private')->put($request->attachment_path, 'isi berkas');

        // Opsi B: semua engineer boleh membuka pekerjaan engineer lain.
        $html = $this->actingAs($techB)
            ->get(route('teknisi.tasks.show', $request))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(__('Read-only task view'), $html);

        $this->actingAs($techB)
            ->get(route('teknisi.technical-requests.show', $request))
            ->assertOk();

        $this->actingAs($techB)
            ->get(route('teknisi.technical-requests.attachment', $request))
            ->assertOk();

        // Opsi A: hanya pemilik/support/kepala teknisi yang boleh mengubah.
        $this->actingAs($techB)
            ->post(route('sales.technical-requests.progress', $request), ['notes' => 'Coba ubah.'])
            ->assertForbidden();
        $this->assertSame('assigned', $request->refresh()->status);
    }

    public function test_reassignment_keeps_view_access_but_moves_work_rights(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $techA = $this->userWithRole('technician');
        $techB = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'status' => 'accepted',
            'assigned_technician_id' => null,
        ]);

        $this->actingAs($leadTech)->post(route('sales.technical-requests.assign', $request), [
            'technician_id' => $techA->id,
        ])->assertRedirect();

        $this->actingAs($techA)->get(route('teknisi.tasks.show', $request))->assertOk();

        $this->actingAs($leadTech)->post(route('sales.technical-requests.assign', $request), [
            'technician_id' => $techB->id,
        ])->assertRedirect();

        // Engineer lama tetap bisa melihat (read-only), tetapi tidak bisa
        // lagi mengubah progres.
        $this->actingAs($techA)->get(route('teknisi.tasks.show', $request))->assertOk();
        $this->actingAs($techA)
            ->post(route('sales.technical-requests.progress', $request), ['notes' => 'Masih ikut.'])
            ->assertForbidden();
        $this->actingAs($techB)->get(route('teknisi.tasks.show', $request))->assertOk();

        $html = $this->actingAs($techB)->get(route('teknisi.work.index'))->assertOk()->getContent();
        $this->assertStringContainsString($request->title, $html);
    }

    public function test_task_detail_shows_full_customer_request_information_and_work_actions(): void
    {
        $sales = $this->userWithRole('sales');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales, [
            'address' => 'Jl. Fallback Alamat 22',
            'contact_person' => 'Ibu Sari',
            'phone' => '081200001111',
        ]);
        $request = $this->makeRequest($sales, $lead, [
            'assigned_technician_id' => $tech->id,
            'request_type' => 'installation',
            'title' => 'Instalasi CCTV Gudang',
            'purpose' => 'Pasang 8 titik CCTV di gudang',
            'location' => null,
            'pic_contact_name' => null,
            'pic_contact_phone' => null,
            'notes' => 'Gerbang belakang agak sempit',
        ]);

        $html = $this->actingAs($tech)
            ->get(route('teknisi.tasks.show', $request))
            ->assertOk()
            ->getContent();

        // Informasi request Sales.
        $this->assertStringContainsString('Instalasi CCTV Gudang', $html);
        $this->assertStringContainsString(TechnicalRequest::typeLabel('installation'), $html);
        $this->assertStringContainsString(TechnicalRequest::statusLabel('assigned'), $html);
        $this->assertStringContainsString('Pasang 8 titik CCTV di gudang', $html);
        $this->assertStringContainsString('Gerbang belakang agak sempit', $html);

        // Customer + fallback alamat/PIC dari data customer.
        $this->assertStringContainsString($lead->customer->name, $html);
        $this->assertStringContainsString('Jl. Fallback Alamat 22', $html);
        $this->assertStringContainsString('Ibu Sari', $html);
        $this->assertStringContainsString('081200001111', $html);

        // Engineer utama boleh mengerjakan langsung dari Tugas Saya, tetapi
        // tetap tidak boleh assign/review (itu wewenang koordinator).
        $this->assertStringNotContainsString(__('Read-only task view'), $html);
        $this->assertStringContainsString(__('Request actions'), $html);
        $this->assertStringContainsString(route('sales.technical-requests.complete', $request), $html);
        $this->assertStringNotContainsString(route('sales.technical-requests.assign', $request), $html);
        $this->assertStringNotContainsString(route('sales.technical-requests.review', $request), $html);
    }

    public function test_estimate_task_is_not_accessible_from_my_tasks(): void
    {
        $sales = $this->userWithRole('sales');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $estimate = $this->makeRequest($sales, $lead, [
            'request_type' => 'estimate',
            'title' => 'Estimasi Harga',
            'assigned_technician_id' => $tech->id,
        ]);

        $this->actingAs($tech)
            ->get(route('teknisi.tasks.show', $estimate))
            ->assertNotFound();
    }

    public function test_plain_technician_cannot_review_assign_or_complete_other_requests(): void
    {
        $sales = $this->userWithRole('sales');
        $techA = $this->userWithRole('technician');
        $techB = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);

        $waiting = $this->makeRequest($sales, $lead, [
            'title' => 'Menunggu Review',
            'status' => 'waiting_lead',
            'assigned_technician_id' => null,
        ]);
        $assigned = $this->makeRequest($sales, $lead, [
            'title' => 'Milik Teknisi Lain',
            'status' => 'assigned',
            'assigned_technician_id' => $techB->id,
            'technical_result' => 'Sudah selesai',
        ]);

        $this->actingAs($techA)
            ->post(route('sales.technical-requests.review', $waiting), ['decision' => 'accepted'])
            ->assertForbidden();
        $this->assertSame('waiting_lead', $waiting->refresh()->status);

        $this->actingAs($techA)
            ->post(route('sales.technical-requests.assign', $assigned), ['technician_id' => $techA->id])
            ->assertForbidden();
        $this->assertSame($techB->id, (int) $assigned->refresh()->assigned_technician_id);

        $this->actingAs($techA)
            ->post(route('sales.technical-requests.complete', $assigned))
            ->assertForbidden();
        $this->assertSame('assigned', $assigned->refresh()->status);
    }

    public function test_plain_technician_sees_all_work_and_incoming_requests(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $techA = $this->userWithRole('technician');
        $techB = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);

        $own = $this->makeRequest($sales, $lead, [
            'title' => 'Request Untuk A',
            'assigned_technician_id' => $techA->id,
        ]);
        $other = $this->makeRequest($sales, $lead, [
            'title' => 'Request Untuk B',
            'assigned_technician_id' => $techB->id,
        ]);
        $unassigned = $this->makeRequest($sales, $lead, [
            'title' => 'Request Belum Di-assign',
            'status' => 'waiting_lead',
            'assigned_technician_id' => null,
        ]);

        // Opsi B: engineer biasa melihat pekerjaan engineer lain juga.
        $html = $this->actingAs($techA)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($own->title, $html);
        $this->assertStringContainsString($other->title, $html);

        $incoming = $this->actingAs($techA)
            ->get(route('teknisi.work.index', ['tab' => 'incoming']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($unassigned->title, $incoming);
        $this->assertStringNotContainsString($own->title, $incoming);

        // Koordinator teknis melihat hal yang sama.
        $leadHtml = $this->actingAs($leadTech)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($own->title, $leadHtml);
        $this->assertStringContainsString($other->title, $leadHtml);
    }

    public function test_lead_technician_can_view_all_tasks_and_filter_by_engineer(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $techA = $this->userWithRole('technician');
        $techB = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);

        $taskA = $this->makeRequest($sales, $lead, [
            'title' => 'Tugas Engineer A',
            'assigned_technician_id' => $techA->id,
        ]);
        $taskB = $this->makeRequest($sales, $lead, [
            'title' => 'Tugas Engineer B',
            'assigned_technician_id' => $techB->id,
        ]);

        // Lead Technician adalah koordinator teknis: boleh melihat semua
        // tugas dan memfilter per engineer.
        $html = $this->actingAs($leadTech)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(__('Work'), $html);
        $this->assertStringContainsString($taskA->title, $html);
        $this->assertStringContainsString($taskB->title, $html);

        $filtered = $this->actingAs($leadTech)
            ->get(route('teknisi.work.index', ['technician_id' => $techA->id]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($taskA->title, $filtered);
        $this->assertStringNotContainsString($taskB->title, $filtered);

        // Detail tugas engineer lain juga bisa dibuka (read-only untuk
        // pekerjaan, tetapi aksi assign tetap milik koordinator).
        $this->actingAs($leadTech)
            ->get(route('teknisi.tasks.show', $taskB))
            ->assertOk();
    }

    public function test_sales_cannot_open_technician_tasks(): void
    {
        $sales = $this->userWithRole('sales');

        $this->actingAs($sales)
            ->get(route('teknisi.tasks.index'))
            ->assertForbidden();
    }

    public function test_super_admin_sees_all_technician_tasks_including_unassigned(): void
    {
        $sales = $this->userWithRole('sales');
        $superAdmin = $this->userWithRole('super-admin');
        $techA = $this->userWithRole('technician');
        $techB = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);

        $taskA = $this->makeRequest($sales, $lead, [
            'title' => 'Tugas Teknisi A',
            'assigned_technician_id' => $techA->id,
        ]);
        $taskB = $this->makeRequest($sales, $lead, [
            'title' => 'Tugas Teknisi B',
            'assigned_technician_id' => $techB->id,
        ]);
        $unassigned = $this->makeRequest($sales, $lead, [
            'title' => 'Tugas Belum Di-assign',
            'status' => 'waiting_lead',
            'assigned_technician_id' => null,
        ]);
        $estimate = $this->makeRequest($sales, $lead, [
            'title' => 'Estimasi Super Admin',
            'request_type' => 'estimate',
            'assigned_technician_id' => $techA->id,
        ]);

        $html = $this->actingAs($superAdmin)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(__('Work'), $html);
        $this->assertStringContainsString($taskA->title, $html);
        $this->assertStringContainsString($taskB->title, $html);
        $this->assertStringContainsString(e($techA->name), $html);
        $this->assertStringContainsString(e($techB->name), $html);
        $this->assertStringContainsString(__('All engineers'), $html);
        $this->assertStringNotContainsString($estimate->title, $html);

        // Request yang belum di-assign ada di tab Masuk, bukan Dikerjakan.
        $incomingHtml = $this->actingAs($superAdmin)
            ->get(route('teknisi.work.index', ['tab' => 'incoming']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($unassigned->title, $incomingHtml);
        $this->assertStringNotContainsString($taskA->title, $incomingHtml);
        $this->assertStringNotContainsString($taskB->title, $incomingHtml);

        // Filter per teknisi.
        $filtered = $this->actingAs($superAdmin)
            ->get(route('teknisi.work.index', ['technician_id' => $techA->id]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($taskA->title, $filtered);
        $this->assertStringNotContainsString($taskB->title, $filtered);
        $this->assertStringNotContainsString($unassigned->title, $filtered);

        // Filter khusus tugas yang belum di-assign.
        $unassignedHtml = $this->actingAs($superAdmin)
            ->get(route('teknisi.work.index', ['tab' => 'incoming', 'technician_id' => 'unassigned']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($unassigned->title, $unassignedHtml);
        $this->assertStringNotContainsString($taskA->title, $unassignedHtml);
        $this->assertStringNotContainsString($taskB->title, $unassignedHtml);

        // Input filter tidak valid (array) tidak boleh membuat halaman error.
        $invalid = $this->actingAs($superAdmin)
            ->get(route('teknisi.work.index', ['technician_id' => [$techA->id]]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($taskA->title, $invalid);
        $this->assertStringContainsString($taskB->title, $invalid);
    }

    public function test_super_admin_can_open_any_task_with_full_actions(): void
    {
        $sales = $this->userWithRole('sales');
        $superAdmin = $this->userWithRole('super-admin');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'request_type' => 'installation',
            'title' => 'Instalasi Untuk Super Admin',
            'status' => 'assigned',
            'assigned_technician_id' => $tech->id,
        ]);

        // Aturan baru: instalasi hanya selesai setelah laporan + BAST tanda tangan.
        $installation = Instalasi::create([
            'technical_request_id' => $request->id,
            'customer_id' => $lead->customer_id,
            'sales_user_id' => $sales->id,
            'status' => 'completed',
            'report_file' => 'instalasis/reports/test.pdf',
            'report_file_name' => 'test.pdf',
            'technician_user_id' => $tech->id,
        ]);
        $category = DocumentCategory::firstOrCreate(['name' => 'BAST']);
        $document = ProjectDocument::create([
            'customer_id' => $lead->customer_id,
            'doc_type' => 'bast',
            'document_category_id' => $category->id,
            'file_name' => 'bast.pdf',
            'file_path' => 'bast/test.pdf',
            'uploaded_by' => $superAdmin->id,
        ]);
        $installation->update([
            'bast_document_id' => $document->id,
            'bast_signed_3dy_at' => now(),
            'bast_signed_customer_at' => now(),
        ]);

        $html = $this->actingAs($superAdmin)
            ->get(route('teknisi.tasks.show', $request))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString($request->title, $html);
        $this->assertStringContainsString(__('Request actions'), $html);
        $this->assertStringNotContainsString(__('Read-only task view'), $html);
        $this->assertStringContainsString(route('sales.technical-requests.progress', $request), $html);
        $this->assertStringContainsString(route('sales.technical-requests.result', $request), $html);
        $this->assertStringContainsString(route('sales.technical-requests.complete', $request), $html);
        $this->assertStringContainsString(route('sales.technical-requests.assign', $request), $html);

        // Progres kerja.
        $this->actingAs($superAdmin)
            ->post(route('sales.technical-requests.progress', $request), ['notes' => 'Pengerjaan dimulai super-admin.'])
            ->assertRedirect();
        $this->assertSame('in_progress', $request->refresh()->status);
        $this->assertSame('Pengerjaan dimulai super-admin.', $request->notes);

        // Hasil teknis.
        $this->actingAs($superAdmin)
            ->post(route('sales.technical-requests.result', $request), ['technical_result' => 'Instalasi selesai dan diuji.'])
            ->assertRedirect();
        $this->assertSame('Instalasi selesai dan diuji.', $request->refresh()->technical_result);

        // Selesaikan tugas.
        $this->actingAs($superAdmin)
            ->post(route('sales.technical-requests.complete', $request))
            ->assertRedirect();
        $this->assertSame('completed', $request->refresh()->status);
    }

    public function test_super_admin_can_review_assign_and_download_any_task(): void
    {
        Storage::fake('private');

        $sales = $this->userWithRole('sales');
        $superAdmin = $this->userWithRole('super-admin');
        $tech = $this->userWithRole('technician');
        $lead = $this->makeLead($sales);
        $request = $this->makeRequest($sales, $lead, [
            'title' => 'Survey Belum Direview',
            'status' => 'waiting_lead',
            'assigned_technician_id' => null,
            'attachment_path' => 'tech-requests/1/berkas-super-admin.pdf',
        ]);
        Storage::disk('private')->put($request->attachment_path, 'isi berkas');

        // Detail menampilkan aksi review untuk super-admin.
        $html = $this->actingAs($superAdmin)
            ->get(route('teknisi.tasks.show', $request))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString(route('sales.technical-requests.review', $request), $html);
        $this->assertStringNotContainsString(__('Read-only task view'), $html);

        // Super-admin bisa mengunduh attachment tugas siapa pun.
        $this->actingAs($superAdmin)
            ->get(route('teknisi.technical-requests.attachment', $request))
            ->assertOk();

        // Review lalu assign ke teknisi.
        $this->actingAs($superAdmin)
            ->post(route('sales.technical-requests.review', $request), ['decision' => 'accepted'])
            ->assertRedirect();
        $this->assertSame('accepted', $request->refresh()->status);

        $this->actingAs($superAdmin)
            ->post(route('sales.technical-requests.assign', $request), ['technician_id' => $tech->id])
            ->assertRedirect();
        $this->assertSame('assigned', $request->refresh()->status);
        $this->assertSame($tech->id, (int) $request->assigned_technician_id);

        // Teknisi penerima tetap bisa membuka tugas hasil assign super-admin.
        $this->actingAs($tech)
            ->get(route('teknisi.tasks.show', $request))
            ->assertOk();
    }

    public function test_manual_schedule_appears_in_assigned_engineers_tasks(): void
    {
        $tech = $this->userWithRole('technician');
        $other = $this->userWithRole('technician');

        $customer = Customer::create([
            'name' => 'PT Jadwal Manual',
            'company' => 'Tridaya Group',
            'address' => 'Jl. Jadwal No. 5',
            'contact_person' => 'Pak Jadwal',
            'phone' => '081200001111',
        ]);

        $schedule = TechnicianSchedule::create([
            'user_id' => $tech->id,
            'customer_id' => $customer->id,
            'technician_user_id' => $tech->id,
            'title' => 'Maintenance Server Non Project',
            'description' => 'Cek server cabang',
            'location' => 'Gudang Timur',
            'start_at' => now()->addDay()->setTime(9, 0),
            'end_at' => now()->addDay()->setTime(11, 0),
            'status' => 'scheduled',
        ]);
        $schedule->technicians()->attach($tech->id);

        $html = $this->actingAs($tech)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString($schedule->title, $html);
        $this->assertStringContainsString($customer->name, $html);
        $this->assertStringContainsString(__('Schedule'), $html);
        $this->assertStringContainsString('Gudang Timur', $html);
        $this->assertStringContainsString(TechnicianSchedule::STATUSES['scheduled'], $html);
        $this->assertStringContainsString(
            'teknisi/jadwal?date='.$schedule->start_at->setTimezone('Asia/Jakarta')->toDateString().'&amp;open='.$schedule->id.'&amp;from=work',
            $html
        );

        // Engineer lain boleh melihat (Opsi B), tetapi jadwal ini tidak
        // muncul saat scope "My work".
        $otherHtml = $this->actingAs($other)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($schedule->title, $otherHtml);

        $mineHtml = $this->actingAs($other)
            ->get(route('teknisi.work.index', ['scope' => 'mine']))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString($schedule->title, $mineHtml);
    }

    public function test_support_engineer_sees_manual_schedule_and_coordinator_can_filter_it(): void
    {
        $lead = $this->userWithRole('lead-technician');
        $main = $this->userWithRole('technician');
        $support = $this->userWithRole('technician');

        $customer = Customer::create([
            'name' => 'PT Support Jadwal',
            'company' => 'Tridaya Group',
            'address' => 'Jl. Support No. 8',
            'contact_person' => 'Pak Support',
            'phone' => '081200002222',
        ]);

        $schedule = TechnicianSchedule::create([
            'user_id' => $lead->id,
            'customer_id' => $customer->id,
            'technician_user_id' => $main->id,
            'title' => 'Instalasi Jaringan Support',
            'start_at' => now()->addDay()->setTime(13, 0),
            'end_at' => now()->addDay()->setTime(15, 0),
            'status' => 'scheduled',
        ]);
        $schedule->technicians()->sync([$main->id, $support->id]);

        // Engineer pendukung melihat jadwal yang sama di daftar tugasnya.
        $supportHtml = $this->actingAs($support)
            ->get(route('teknisi.work.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($schedule->title, $supportHtml);
        $this->assertStringContainsString($main->name, $supportHtml);

        // Koordinator bisa memfilter berdasarkan engineer pendukung.
        $filtered = $this->actingAs($lead)
            ->get(route('teknisi.work.index', ['technician_id' => $support->id]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($schedule->title, $filtered);
        $this->assertStringContainsString($customer->name, $filtered);

        // Filter engineer lain tidak menampilkan jadwal ini.
        $other = $this->userWithRole('technician');
        $otherHtml = $this->actingAs($lead)
            ->get(route('teknisi.work.index', ['technician_id' => $other->id]))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString($schedule->title, $otherHtml);
    }

    public function test_schedule_status_and_search_filter_apply_to_schedule_tasks(): void
    {
        $lead = $this->userWithRole('lead-technician');
        $tech = $this->userWithRole('technician');

        $customer = Customer::create([
            'name' => 'PT Cari Jadwal',
            'company' => 'Tridaya Group',
            'address' => 'Jl. Cari No. 9',
            'contact_person' => 'Pak Cari',
            'phone' => '081200003333',
        ]);

        $active = TechnicianSchedule::create([
            'user_id' => $lead->id,
            'customer_id' => $customer->id,
            'technician_user_id' => $tech->id,
            'title' => 'Survey Lokasi Cari',
            'start_at' => now()->addDay()->setTime(9, 0),
            'end_at' => now()->addDay()->setTime(11, 0),
            'status' => 'scheduled',
        ]);
        $active->technicians()->attach($tech->id);

        $done = TechnicianSchedule::create([
            'user_id' => $lead->id,
            'customer_id' => $customer->id,
            'technician_user_id' => $tech->id,
            'title' => 'Jadwal Sudah Selesai',
            'start_at' => now()->subDay()->setTime(9, 0),
            'end_at' => now()->subDay()->setTime(11, 0),
            'status' => 'completed',
        ]);
        $done->technicians()->attach($tech->id);

        $scheduled = $this->actingAs($lead)
            ->get(route('teknisi.work.index', ['tab' => 'active']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($active->title, $scheduled);
        $this->assertStringNotContainsString($done->title, $scheduled);

        $completed = $this->actingAs($lead)
            ->get(route('teknisi.work.index', ['tab' => 'done']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($done->title, $completed);
        $this->assertStringNotContainsString($active->title, $completed);

        $search = $this->actingAs($lead)
            ->get(route('teknisi.work.index', ['q' => 'Cari Jadwal']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($customer->name, $search);
        $this->assertStringContainsString($active->title, $search);
    }

    public function test_unassigned_filter_includes_schedule_without_engineer(): void
    {
        $lead = $this->userWithRole('lead-technician');

        $schedule = TechnicianSchedule::create([
            'user_id' => $lead->id,
            'title' => 'Jadwal Belum Ada Engineer',
            'start_at' => now()->addDay()->setTime(9, 0),
            'end_at' => now()->addDay()->setTime(11, 0),
            'status' => 'scheduled',
        ]);

        $html = $this->actingAs($lead)
            ->get(route('teknisi.work.index', ['technician_id' => 'unassigned']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString($schedule->title, $html);
    }

    public function test_lead_technician_sees_engineer_work_menu_in_sidebar(): void
    {
        $lead = $this->userWithRole('lead-technician');

        $html = $this->actingAs($lead)
            ->get(route('teknisi.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(route('teknisi.work.index'), $html);
        $this->assertStringContainsString(__('Work'), $html);
    }
}
