<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Antrean Inside Sales memisahkan request quotation dan request dokumen. */
class InsideSalesDocumentRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeTask(User $sales, User $inside, string $type, string $title): LeadTask
    {
        $customer = Customer::create(['name' => 'PT Antrean '.uniqid()]);
        $lead = Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'warm',
            'assigned_to' => $sales->id,
            'incoming_date' => now()->toDateString(),
        ]);

        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => $title,
            'request_type' => $type,
            'document_type' => $type === LeadTask::REQUEST_TYPE_DOCUMENT ? 'tender' : null,
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'waiting_inside_sales',
        ]);
    }

    public function test_queue_shows_document_badge_and_type_filter(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');

        $quotation = $this->makeTask($sales, $inside, LeadTask::REQUEST_TYPE_QUOTATION, 'Buat quotation CCTV');
        $document = $this->makeTask($sales, $inside, LeadTask::REQUEST_TYPE_DOCUMENT, 'Isi form tender');

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.requests.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString($quotation->title, $html);
        $this->assertStringContainsString($document->title, $html);
        $this->assertStringContainsString('Dokumen Tender', $html);

        $documentsOnly = $this->actingAs($inside)
            ->get(route('inside-sales.requests.index', ['jenis' => 'document']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString($document->title, $documentsOnly);
        $this->assertStringNotContainsString($quotation->title, $documentsOnly);

        $quotationsOnly = $this->actingAs($inside)
            ->get(route('inside-sales.requests.index', ['jenis' => 'quotation']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString($quotation->title, $quotationsOnly);
        $this->assertStringNotContainsString($document->title, $quotationsOnly);
    }

    public function test_document_request_does_not_offer_quotation_button(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $document = $this->makeTask($sales, $inside, LeadTask::REQUEST_TYPE_DOCUMENT, 'Isi form tender');

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.requests.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString(
            route('inside-sales.quotations.create', $document),
            $html
        );
        $this->assertStringContainsString(__('Waiting for document'), $html);
    }

    public function test_inside_sales_only_sees_own_document_requests(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $otherInside = $this->userWithRole('inside-sales');

        $mine = $this->makeTask($sales, $inside, LeadTask::REQUEST_TYPE_DOCUMENT, 'Tender milik saya');
        $other = $this->makeTask($sales, $otherInside, LeadTask::REQUEST_TYPE_DOCUMENT, 'Tender PIC lain');

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.requests.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString($mine->title, $html);
        $this->assertStringNotContainsString($other->title, $html);
    }
}
