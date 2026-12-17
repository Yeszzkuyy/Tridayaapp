<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdminHubTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(string $role): User
    {
        Artisan::call('db:seed', ['--class' => 'RoleAndPermissionSeeder']);
        $user = User::factory()->create();
        $user->assignRole($role);
        return $user;
    }

    public function test_admin_and_management_can_access_admin_hub(): void
    {
        // Admin role (manage-admin, view-admin)
        $admin = $this->loginAs('admin');
        $this->actingAs($admin)
            ->get(route('manage.admin.index'))
            ->assertOk()
            ->assertSee(__('Admin Dashboard'))
            ->assertSee(__('Purchasing'))
            ->assertSee(__('Finance'))
            ->assertSee(__('Documents'));

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('admin.hub'), false);

        // Management role (manage-sales-leads, view-admin)
        $management = $this->loginAs('management');
        $this->actingAs($management)
            ->get(route('manage.admin.index'))
            ->assertOk()
            ->assertSee(__('Admin Dashboard'));
    }

    public function test_unauthorized_roles_cannot_access_admin_hub(): void
    {
        // Sales tetap bisa membaca quotation sendiri, tetapi bukan Admin Hub.
        foreach (['sales', 'marketing', 'technician'] as $role) {
            $user = $this->loginAs($role);
            $this->actingAs($user)
                ->get(route('manage.admin.index'))
                ->assertForbidden();
        }
    }

    public function test_admin_hub_pt_group_filter(): void
    {
        $admin = $this->loginAs('admin');
        $this->actingAs($admin);

        $workType = WorkType::create(['name' => 'Instalasi']);

        $custNti = Customer::create(['name' => 'PT NTI Client', 'pt_group' => 'NTI']);
        $custMgk = Customer::create(['name' => 'PT MGK Client', 'pt_group' => 'MGK']);

        $projNti = Project::create([
            'customer_id' => $custNti->id,
            'work_type_id' => $workType->id,
            'project_name' => 'Project NTI Alpha',
        ]);
        $projMgk = Project::create([
            'customer_id' => $custMgk->id,
            'work_type_id' => $workType->id,
            'project_name' => 'Project MGK Beta',
        ]);

        // Filter NTI
        $response = $this->get(route('manage.admin.index', ['pt_group' => 'NTI']))
            ->assertOk();

        $response->assertSee('Project NTI Alpha');
        $response->assertDontSee('Project MGK Beta');
    }

    public function test_prefill_create_invoice_from_project(): void
    {
        $admin = $this->loginAs('admin');
        $this->actingAs($admin);

        $workType = WorkType::create(['name' => 'Instalasi']);

        $customer = Customer::create(['name' => 'Customer XYZ']);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'won',
        ]);

        $proposal = Proposal::create([
            'lead_id' => $lead->id,
            'proposal_number' => 'PROP-2026-001',
            'created_by' => $admin->id,
            'proposal_date' => now(),
            'valid_until' => now()->addDays(14),
            'customer' => $customer->name,
            'subtotal' => 10000000,
            'grand_total' => 11100000,
            'status' => 'accepted',
        ]);

        $project = Project::create([
            'customer_id' => $customer->id,
            'work_type_id' => $workType->id,
            'proposal_id' => $proposal->id,
            'project_name' => 'Proyek Pengadaan Server',
        ]);

        $response = $this->get(route('admin.invoices.create', ['project_id' => $project->id]))
            ->assertOk();

        $response->assertSee((string) $customer->id);
        $response->assertSee('11100000');
        $response->assertSee('PROP-2026-001');
    }

    public function test_prefill_create_payment_from_invoice(): void
    {
        $admin = $this->loginAs('admin');
        $this->actingAs($admin);

        $customer = Customer::create(['name' => 'Client Pay Test']);
        $invoice = Invoice::create([
            'invoice_number' => 'INV-2026-0099',
            'customer_id' => $customer->id,
            'amount' => 5000000,
            'status' => 'unpaid',
            'issue_date' => now(),
            'created_by' => $admin->id,
        ]);

        $response = $this->get(route('admin.payments.create', ['invoice_id' => $invoice->id]))
            ->assertOk();

        $response->assertSee('5000000');
        $response->assertSee('INV-2026-0099');
    }

    public function test_legacy_request_harga_module_is_removed_from_app_and_admin_hub(): void
    {
        foreach ([
            'teknisi.request-hargas.index',
            'teknisi.request-hargas.create',
            'teknisi.request-hargas.show',
            'teknisi.request-hargas.store',
            'teknisi.request-hargas.update',
            'teknisi.request-hargas.destroy',
            'teknisi.request-hargas.edit',
        ] as $routeName) {
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($routeName), "Route {$routeName} masih aktif.");
        }

        $technician = $this->loginAs('technician');
        $this->actingAs($technician)->get('/teknisi/request-hargas')->assertNotFound();
        $this->actingAs($technician)->post('/teknisi/request-hargas', [])->assertNotFound();

        $admin = $this->loginAs('admin');
        $html = $this->actingAs($admin)
            ->get(route('manage.admin.index'))
            ->assertOk()
            ->assertSee(__('Supplier Purchase Orders (PO) Terbaru'))
            ->assertDontSee('/teknisi/request-hargas')
            ->assertDontSee(__('Antrean Request Harga Teknisi'))
            ->getContent();

        $this->assertStringNotContainsString('teknisi.request-hargas', $html);
    }
}
