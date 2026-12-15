<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use App\Notifications\LeadAssignedNotification;
use App\Notifications\NewLeadNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class ManageSalesTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(string $role): User
    {
        Artisan::call('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
        $user = User::factory()->create();
        $user->assignRole($role);
        return $user;
    }

    private function makeLead(?User $assignee = null, string $customerName = 'PT Uji Sales'): Lead
    {
        $customer = Customer::create(['name' => $customerName]);
        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'end_user',
            'status' => 'cool',
            'incoming_date' => now()->toDateString(),
            'assigned_to' => $assignee?->id,
        ]);
    }

    public function test_management_can_open_manage_sales(): void
    {
        $this->actingAs($this->loginAs('management'))
            ->get(route('manage-sales.index'))
            ->assertOk()
            ->assertSee('Manage Sales')
            ->assertSee(route('sales.schedules.index'), false)
            ->assertSee(__('Sales Agenda'));
    }

    public function test_actions_column_opens_customer_detail(): void
    {
        $management = $this->loginAs('management');
        $lead = $this->makeLead();

        $res = $this->actingAs($management)
            ->get(route('manage-sales.index'))
            ->assertOk();

        $res->assertSee(route('customers.show', $lead->customer), false);
        $res->assertSee(__('View customer detail'));
        $res->assertDontSee(route('manage-sales.edit', $lead), false);
    }

    public function test_marketing_and_sales_cannot_open_manage_sales(): void
    {
        foreach (['marketing', 'sales'] as $role) {
            $this->actingAs($this->loginAs($role))
                ->get(route('manage-sales.index'))
                ->assertForbidden();
        }
    }

    public function test_management_assigns_lead_to_sales(): void
    {
        $management = $this->loginAs('management');
        $sales = User::factory()->create();
        $sales->assignRole('sales');
        $lead = $this->makeLead();
        $this->withoutDefer();

        $this->actingAs($management)
            ->post(route('manage-sales.assign', $lead), ['assigned_to' => $sales->id])
            ->assertRedirect(route('manage-sales.index'));

        $lead->refresh();
        $this->assertSame($sales->id, $lead->assigned_to);
        $this->assertSame($management->id, $lead->assigned_by);
        $this->assertNotNull($lead->assigned_at);
        $this->assertNotNull(LeadActivity::where('lead_id', $lead->id)->where('action', 'assigned')->first());

        $this->actingAs($management)->get(route('manage-sales.index'))->assertOk();
    }

    public function test_manage_sales_dropdown_lists_inside_sales_and_selects_retail_pic(): void
    {
        $management = $this->loginAs('management');
        $dini = User::factory()->create(['name' => 'Dini']);
        $dini->assignRole('inside-sales');
        $aldy = User::factory()->create(['name' => 'Aldy']);
        $aldy->assignRole(['inside-sales', 'sales-nti']);
        $sales = User::factory()->create(['name' => 'Sari Sales']);
        $sales->assignRole('sales');

        $lead = $this->makeLead($dini, 'PT Retail Dini');
        $lead->update(['opportunity_type' => 'retail']);

        $html = $this->actingAs($management)
            ->get(route('manage-sales.index'))
            ->assertOk()
            ->getContent();

        // Inside Sales masuk daftar opsi bersama Sales lapangan.
        $this->assertStringContainsString('"value":"'.$dini->id.'","label":"Dini"', $html);
        $this->assertStringContainsString('"value":"'.$aldy->id.'","label":"Aldy"', $html);
        $this->assertStringContainsString('"value":"'.$sales->id.'","label":"Sari Sales"', $html);
        // PIC RETAIL yang sudah assigned (badge Dini ASSIGNED) ikut terpilih di dropdown.
        $this->assertMatchesRegularExpression('/name="assigned_to"\s+value="'.$dini->id.'"/', $html);
    }

    public function test_manage_sales_dropdown_stays_unselected_for_project_assigned_to_management(): void
    {
        $management = $this->loginAs('management');
        $managementSales = User::factory()->create(['name' => 'Christina Yoan']);
        $managementSales->assignRole('management');
        $sales = User::factory()->create(['name' => 'Sari Sales']);
        $sales->assignRole('sales');

        $lead = $this->makeLead($managementSales, 'PT Project Management');
        $lead->update(['opportunity_type' => 'project']);

        $html = $this->actingAs($management)
            ->get(route('manage-sales.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('"value":"'.$managementSales->id.'","label":"Christina Yoan"', $html);
        $this->assertStringContainsString('"value":"'.$sales->id.'","label":"Sari Sales"', $html);
        $this->assertMatchesRegularExpression('/name="assigned_to"\s+value=""/', $html);
    }

    public function test_management_can_assign_lead_to_inside_sales(): void
    {
        $management = $this->loginAs('management');
        $dini = User::factory()->create(['name' => 'Dini']);
        $dini->assignRole('inside-sales');
        $lead = $this->makeLead();
        $this->withoutDefer();
        Notification::fake();

        $this->actingAs($management)
            ->postJson(route('manage-sales.assign', $lead), ['assigned_to' => $dini->id])
            ->assertOk()
            ->assertJson([
                'lead_id' => $lead->id,
                'assigned_to' => $dini->id,
                'assignee_name' => 'Dini',
            ]);

        $this->assertSame($dini->id, (int) $lead->fresh()->assigned_to);

        // Setelah assign, badge STATUS dan dropdown memakai PIC yang sama.
        $html = $this->actingAs($management)
            ->get(route('manage-sales.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Dini', $html);
        $this->assertMatchesRegularExpression('/name="assigned_to"\s+value="'.$dini->id.'"/', $html);
    }

    public function test_management_assigns_lead_to_sales_via_json(): void
    {
        $management = $this->loginAs('management');
        $sales = User::factory()->create();
        $sales->assignRole('sales');
        $lead = $this->makeLead();
        $this->withoutDefer();
        Notification::fake();

        $debug = $this->actingAs($management)
            ->postJson(route('manage-sales.assign', $lead), ['assigned_to' => $sales->id]);
        $debug->assertOk()
            ->assertJson([
                'lead_id' => $lead->id,
                'assigned_to' => $sales->id,
                'assignee_name' => $sales->name,
            ]);

        $lead->refresh();
        $this->assertSame($sales->id, $lead->assigned_to);
        $this->assertSame($management->id, $lead->assigned_by);
        $this->assertNotNull($lead->assigned_at);
        Notification::assertSentTo($sales, LeadAssignedNotification::class);
    }

    /**
     * Lonceng sales penerima harus sudah tersimpan saat response assign
     * selesai, bukan menunggu callback setelah response (defer).
     */
    public function test_assign_stores_bell_notification_immediately(): void
    {
        $management = $this->loginAs('management');
        $sales = User::factory()->create();
        $sales->assignRole('sales');
        $lead = $this->makeLead();

        $this->actingAs($management)
            ->postJson(route('manage-sales.assign', $lead), ['assigned_to' => $sales->id])
            ->assertOk();

        $this->assertSame(1, $sales->notifications()
            ->where('type', LeadAssignedNotification::class)
            ->count());
    }

    /**
     * Pembersihan notifikasi lama tidak boleh gagal hanya karena ada simbol
     * unicode pada notifikasi lead lain (penyebab 500 di PostgreSQL).
     */
    public function test_assign_cleans_old_notifications_with_special_characters(): void
    {
        $management = $this->loginAs('management');
        $sales = User::factory()->create();
        $sales->assignRole('sales');
        $lead = $this->makeLead();

        // Notifikasi lead lain dengan simbol (dulu membuat cast jsonb gagal).
        DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => NewLeadNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $management->id,
            'data' => [
                'lead_id' => 999,
                'customer' => 'WA Sales WANI • 628999000111',
                'url' => '/manage-sales',
            ],
        ]);

        $this->actingAs($management)
            ->postJson(route('manage-sales.assign', $lead), ['assigned_to' => $sales->id])
            ->assertOk();

        $this->assertSame($sales->id, $lead->fresh()->assigned_to);
    }

    public function test_management_cannot_assign_to_non_sales_user(): void
    {
        $this->actingAs($this->loginAs('management'));
        $teknisi = User::factory()->create();
        $teknisi->assignRole('technician');
        $lead = $this->makeLead();

        $this->actingAs($this->loginAs('management'))
            ->post(route('manage-sales.assign', $lead), ['assigned_to' => $teknisi->id])
            ->assertStatus(422);

        $this->assertNull($lead->fresh()->assigned_to);
    }

    public function test_management_updates_moved_fields(): void
    {
        $management = $this->loginAs('management');
        $sales = User::factory()->create();
        $sales->assignRole('sales');
        $lead = $this->makeLead();

        $this->actingAs($management)
            ->put(route('manage-sales.update', $lead), [
                'solusi' => 'Solusi A',
                'progress_notes' => 'Sudah dihubungi',
                'notes' => 'Catatan internal',
                'assigned_to' => $sales->id,
            ])
            ->assertRedirect(route('manage-sales.index'));

        $lead->refresh();
        $this->assertSame('Solusi A', $lead->solusi);
        $this->assertSame('Sudah dihubungi', $lead->progress_notes);
        $this->assertSame('Catatan internal', $lead->notes);
        $this->assertSame($sales->id, $lead->assigned_to);
        $this->assertNotNull($lead->assigned_at);
    }

    public function test_management_cannot_change_lead_pt_group(): void
    {
        $management = $this->loginAs('management');
        $lead = $this->makeLead();

        // PT hanya bisa diganti lewat menu Lead; Manage Sales mengabaikannya.
        $this->actingAs($management)
            ->put(route('manage-sales.update', $lead), ['pt_group' => 'MGK'])
            ->assertRedirect(route('manage-sales.index'));

        $this->assertSame('NTI', $lead->fresh()->pt_group);
        $this->assertNull(LeadActivity::where('lead_id', $lead->id)->where('action', 'updated')->first());
    }

    public function test_management_pt_field_is_absent_from_pages(): void
    {
        $management = $this->loginAs('management');
        $lead = $this->makeLead();

        $index = $this->actingAs($management)->get(route('manage-sales.index'))->getContent();
        $this->assertStringNotContainsString('name="pt_group"', $index);
        $this->assertStringContainsString('NTI', $index);

        $edit = $this->actingAs($management)->get(route('manage-sales.edit', $lead))->getContent();
        $this->assertStringNotContainsString('name="pt_group"', $edit);
        $this->assertStringContainsString('NTI', $edit);
    }

    public function test_management_changing_pt_keeps_assignment(): void
    {
        $management = $this->loginAs('management');
        $sales = User::factory()->create();
        $sales->assignRole('sales');
        $lead = $this->makeLead($sales);

        // Kirim pt_group sekaligus assignee: penugasan tetap tersimpan,
        // PT lead tidak ikut berubah.
        $this->actingAs($management)
            ->put(route('manage-sales.update', $lead), [
                'pt_group' => 'WANI',
                'assigned_to' => $sales->id,
            ])
            ->assertRedirect(route('manage-sales.index'));

        $lead->refresh();
        $this->assertSame('NTI', $lead->pt_group);
        $this->assertSame($sales->id, $lead->assigned_to);
    }

    public function test_sales_sees_only_own_assigned_leads(): void
    {
        $sales = $this->loginAs('sales');
        $otherSales = User::factory()->create();
        $otherSales->assignRole('sales');

        $mine = $this->makeLead($sales, 'PT Milik Saya');
        $otherLead = $this->makeLead($otherSales, 'PT Milik Sales Lain');

        $res = $this->actingAs($sales)->get(route('sales.my-leads'))->assertOk();

        $this->assertStringContainsString($mine->customer->name, $res->getContent());
        $this->assertStringNotContainsString($otherLead->customer->name, $res->getContent());
        $this->assertSame(1, Lead::where('assigned_to', $sales->id)->count());
    }

    public function test_sales_dashboard_renders_scoped_to_own_account(): void
    {
        $sales = $this->loginAs('sales');
        $otherSales = User::factory()->create();
        $otherSales->assignRole('sales');

        $mine = $this->makeLead($sales, 'PT Dasbor Saya');
        $otherLead = $this->makeLead($otherSales, 'PT Dasbor Lain');

        FollowUp::create([
            'customer_id' => $mine->customer_id,
            'lead_id' => $mine->id,
            'follow_up_date' => now()->subDay()->toDateString(),
            'description' => 'FU Mendesak Saya',
            'created_by' => $sales->id,
        ]);
        FollowUp::create([
            'customer_id' => $otherLead->customer_id,
            'lead_id' => $otherLead->id,
            'follow_up_date' => now()->subDay()->toDateString(),
            'description' => 'FU Sales Lain',
            'created_by' => $otherSales->id,
        ]);

        $res = $this->actingAs($sales)->get(route('sales.dashboard'))->assertOk();
        $content = $res->getContent();

        $this->assertStringContainsString('Sales Dashboard', $content);
        $this->assertStringContainsString($mine->customer->name, $content);
        $this->assertStringNotContainsString($otherLead->customer->name, $content);
    }

    public function test_my_leads_keeps_table_without_dashboard_sections(): void
    {
        $sales = $this->loginAs('sales');
        $this->makeLead($sales, 'PT Tabel Saya');

        $res = $this->actingAs($sales)->get(route('sales.my-leads'))->assertOk();
        $content = $res->getContent();

        $this->assertStringContainsString('PT Tabel Saya', $content);
        $this->assertStringContainsString('My Leads', $content);
        $this->assertStringContainsString('Search customer', $content);
        $this->assertStringNotContainsString('My Lead Status', $content);
    }

    public function test_export_neutralizes_formula_cells(): void
    {
        $sales = $this->loginAs('sales');
        $lead = $this->makeLead($sales, '=HYPERLINK("http://evil", "Klik")');
        $lead->update(['kebutuhan' => '+cmd|calc']);

        $content = $this->actingAs($sales)->get(route('sales.my-leads.export'))->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringContainsString("'+cmd|calc", $content);
    }

    public function test_marketing_can_store_lead_without_assignment(): void
    {
        $user = $this->loginAs('marketing');
        $customer = Customer::create(['name' => 'PT Tanpa Sales']);

        $this->actingAs($user)->post(route('leads.store'), [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'pt_group' => 'MGK',
            'segment' => 'end_user',
            'kebutuhan' => 'Jaringan kantor',
            'project_name' => 'Proyek Jaringan Tanpa Sales',
            'need_type' => 'network',
            'incoming_date' => now()->toDateString(),
        ])->assertRedirect(route('leads.index'));

        $lead = Lead::where('customer_id', $customer->id)->first();
        $this->assertNotNull($lead);
        $this->assertNull($lead->assigned_to);
    }

    public function test_create_form_does_not_offer_sales_assignment(): void
    {
        $res = $this->actingAs($this->loginAs('marketing'))
            ->get(route('leads.create'))
            ->assertOk();

        $this->assertStringNotContainsString('assigned_to', $res->getContent());
        $this->assertStringContainsString(__('Lead dari PT'), $res->getContent());
    }

    public function test_management_activity_log_shows_management_actions(): void
    {
        $management = $this->loginAs('management');
        $sales = User::factory()->create();
        $sales->assignRole('sales');
        $lead = $this->makeLead();

        $this->actingAs($management)
            ->post(route('manage-sales.assign', $lead), ['assigned_to' => $sales->id])
            ->assertRedirect(route('manage-sales.index'));

        $this->actingAs($management)
            ->get(route('manage-sales.activity-log'))
            ->assertOk()
            ->assertSee('Activity Log')
            ->assertSee($management->name);
    }

    public function test_activity_log_tolerates_legacy_scalar_changes(): void
    {
        $management = $this->loginAs('management');
        $lead = $this->makeLead();

        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $management->id,
            'action' => 'created',
            'changes' => ['source' => 'whatsapp', 'sender' => '6281998880921'],
        ]);

        $this->actingAs($management)
            ->get(route('manage-sales.activity-log'))
            ->assertOk()
            ->assertSee('6281998880921');
    }

    public function test_activity_log_feed_endpoint_returns_partial(): void
    {
        $management = $this->loginAs('management');
        $lead = $this->makeLead();

        LeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $management->id,
            'action' => 'created',
            'changes' => ['source' => 'whatsapp'],
        ]);

        $response = $this->actingAs($management)
            ->get(route('manage-sales.activity-log.feed'))
            ->assertOk();

        $response->assertSee($management->name);
        $this->assertStringNotContainsString('<html', $response->getContent());
    }

    public function test_sales_cannot_open_activity_log(): void
    {
        $this->actingAs($this->loginAs('sales'))
            ->get(route('manage-sales.activity-log'))
            ->assertForbidden();
    }
}