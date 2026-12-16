<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationPhonePrefillTest extends TestCase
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

    private function leadFor(Customer $customer, User $sales): Lead
    {
        return Lead::create([
            'customer_id' => $customer->id,
            'pt_group' => 'NTI',
            'segment' => 'vendor',
            'status' => 'hot',
            'assigned_to' => $sales->id,
        ]);
    }

    private function createWithTask(Lead $lead, User $sales, User $inside): LeadTask
    {
        return LeadTask::create([
            'lead_id' => $lead->id,
            'title' => 'Buatkan quotation',
            'opportunity_type' => 'project',
            'assigned_to' => $inside->id,
            'created_by' => $sales->id,
            'status' => 'waiting_inside_sales',
        ]);
    }

    private function contactPhoneFromHtml(string $html): ?string
    {
        $this->assertMatchesRegularExpression('/<input[^>]*name="contact_phone"[^>]*>/', $html);
        preg_match('/<input[^>]*name="contact_phone"[^>]*value="([^"]*)"/', $html, $matches);

        return $matches[1] ?? null;
    }

    public function test_priority_uses_pic_whatsapp_first_then_company_phone(): void
    {
        $sales = $this->userWithRole('sales');
        $customer = Customer::create([
            'name' => 'PT Prioritas Phone',
            'pt_group' => 'NTI',
            'phone' => '0800-COMPANY',
            'whatsapp' => '62800-COMPANY-WA',
        ]);
        $contact = CustomerContact::create([
            'customer_id' => $customer->id,
            'name' => 'PIC Utama',
            'phone' => '0800-PIC-PHONE',
            'whatsapp' => '62800-PIC-WA',
            'is_primary' => true,
        ]);
        $lead = $this->leadFor($customer, $sales);

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->getContent();
        $this->assertSame('62800-PIC-WA', $this->contactPhoneFromHtml($html));

        // WhatsApp PIC kosong: pakai Telepon Kantor, bukan WhatsApp PIC lain.
        $contact->update(['whatsapp' => '   ']);
        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->getContent();
        $this->assertSame('0800-COMPANY', $this->contactPhoneFromHtml($html));

        // WhatsApp PIC berisi strip juga dianggap kosong.
        $contact->update(['whatsapp' => '-']);
        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->getContent();
        $this->assertSame('0800-COMPANY', $this->contactPhoneFromHtml($html));
    }

    public function test_phone_defaults_to_dash_when_both_sources_are_empty(): void
    {
        $sales = $this->userWithRole('sales');
        $customer = Customer::create([
            'name' => 'PT Tanpa Nomor',
            'pt_group' => 'NTI',
            'phone' => '   ',
            'whatsapp' => '62800-COMPANY-WA',
        ]);
        CustomerContact::create([
            'customer_id' => $customer->id,
            'name' => 'PIC Kosong',
            'phone' => '0800-PIC-PHONE',
            'whatsapp' => '-',
            'is_primary' => true,
        ]);
        $lead = $this->leadFor($customer, $sales);

        $html = $this->actingAs($sales)
            ->get(route('sales.proposals.create', ['lead_id' => $lead->id]))
            ->assertOk()
            ->getContent();

        $this->assertSame('-', $this->contactPhoneFromHtml($html));
    }

    public function test_inside_sales_quotation_from_request_uses_same_phone_priority(): void
    {
        $sales = $this->userWithRole('sales');
        $inside = $this->userWithRole('inside-sales');
        $customer = Customer::create([
            'name' => 'PT Request Phone',
            'pt_group' => 'NTI',
            'phone' => '0800-COMPANY',
            'whatsapp' => '62800-COMPANY-WA',
        ]);
        CustomerContact::create([
            'customer_id' => $customer->id,
            'name' => 'PIC Request',
            'phone' => '0800-PIC-PHONE',
            'whatsapp' => '62800-PIC-WA',
            'is_primary' => true,
        ]);
        $lead = $this->leadFor($customer, $sales);
        $task = $this->createWithTask($lead, $sales, $inside);

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create', $task))
            ->assertOk()
            ->getContent();

        $this->assertSame('62800-PIC-WA', $this->contactPhoneFromHtml($html));
    }

    public function test_retail_form_json_includes_pic_whatsapp_and_company_phone_and_defaults_phone_to_dash(): void
    {
        $inside = $this->userWithRole('inside-sales');
        $customer = Customer::create([
            'name' => 'PT Retail JSON Phone',
            'pt_group' => 'NTI',
            'phone' => '0800-COMPANY',
            'whatsapp' => '62800-COMPANY-WA',
        ]);
        CustomerContact::create([
            'customer_id' => $customer->id,
            'name' => 'PIC Retail',
            'phone' => '0800-PIC-PHONE',
            'whatsapp' => '62800-PIC-WA',
            'is_primary' => true,
        ]);

        $html = $this->actingAs($inside)
            ->get(route('inside-sales.quotations.create-draft'))
            ->assertOk()
            ->getContent();

        $this->assertSame('-', $this->contactPhoneFromHtml($html));
        $this->assertStringContainsString('"company_phone":"0800-COMPANY"', $html);
        $this->assertStringContainsString('"phone":"0800-COMPANY"', $html);
        $this->assertStringContainsString('"pic_whatsapp":"62800-PIC-WA"', $html);
        $this->assertStringContainsString('"whatsapp":"62800-PIC-WA"', $html);
    }
}
