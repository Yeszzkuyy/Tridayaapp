<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\PriceRequest;
use App\Models\PriceRequestComment;
use App\Models\PriceRequestReply;
use App\Models\TechnicalRequest;
use App\Models\User;
use App\Notifications\PriceRequestCommentNotification;
use App\Notifications\PriceRequestCompletedNotification;
use App\Notifications\PriceRequestCreatedNotification;
use App\Notifications\PriceRequestReviewedNotification;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Request Harga = sistem terpisah dari Request Tim Engineer:
 * sales kirim quotation + customer + notes, engineer membalas dengan file.
 */
class PriceRequestTest extends TestCase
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

    private function makeCustomer(?string $name = null): Customer
    {
        return Customer::create(['name' => $name ?? 'PT Price '.uniqid()]);
    }

    private function makePriceRequest(User $sales, array $overrides = []): PriceRequest
    {
        return PriceRequest::create(array_merge([
            'customer_id' => $this->makeCustomer()->id,
            'requested_by' => $sales->id,
            'quotation_path' => 'price-requests/1/quotation.pdf',
            'status' => 'waiting_lead',
        ], $overrides));
    }

    private function pricingEngineer(): User
    {
        $engineer = $this->userWithRole('lead-technician');
        $engineer->forceFill([
            'name' => 'Amir Mukhtarin',
            'email' => 'amir@tridayaapp.com',
        ])->save();
        config(['services.price_request.pricing_engineer_email' => 'amir@tridayaapp.com']);

        return $engineer;
    }

    public function test_sales_creates_price_request_with_quotation_and_notifies_lead_technician(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $customer = $this->makeCustomer('PT Indoplas Karya');

        $this->actingAs($sales)->post(route('sales.price-requests.store'), [
            'customer_id' => $customer->id,
            'notes' => 'Mohon dihitung ulang untuk 8 titik.',
            'quotation' => UploadedFile::fake()->create('quotation-indoplas.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $request = PriceRequest::firstOrFail();
        $this->assertSame($customer->id, $request->customer_id);
        $this->assertSame($sales->id, $request->requested_by);
        $this->assertSame('waiting_lead', $request->status);
        $this->assertNotNull($request->quotation_path);
        Storage::disk('private')->assertExists($request->quotation_path);

        Notification::assertSentTo($leadTech, PriceRequestCreatedNotification::class);
    }

    public function test_sales_request_is_auto_assigned_to_configured_pricing_engineer(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $amir = User::factory()->create([
            'name' => 'Amir Mukhtarin',
            'email' => 'amir@tridayaapp.com',
        ]);
        $amir->assignRole('lead-technician');
        $otherLeadTech = $this->userWithRole('lead-technician');
        config(['services.price_request.pricing_engineer_email' => 'amir@tridayaapp.com']);
        $customer = $this->makeCustomer('PT Pricing Engineer');

        $this->actingAs($sales)->post(route('sales.price-requests.store'), [
            'customer_id' => $customer->id,
            'quotation' => UploadedFile::fake()->create('quotation.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $request = PriceRequest::firstOrFail();
        $this->assertSame($amir->id, $request->assigned_to);
        $this->assertSame('in_progress', $request->status);
        Notification::assertSentTo($amir, PriceRequestCreatedNotification::class);
        Notification::assertNotSentTo($otherLeadTech, PriceRequestCreatedNotification::class);

        $detail = $this->actingAs($sales)
            ->get(route('sales.price-requests.show', $request))
            ->assertOk()->getContent();
        $this->assertStringContainsString($amir->name, $detail);
        $this->assertStringContainsString(__('Pricing Engineer'), $detail);
        $this->assertStringContainsString(__('Discussion'), $detail);
    }

    public function test_missing_pricing_engineer_uses_lead_technician_fallback(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        config(['services.price_request.pricing_engineer_email' => 'missing@tridayaapp.com']);
        $customer = $this->makeCustomer('PT Fallback Engineer');

        $this->actingAs($sales)->post(route('sales.price-requests.store'), [
            'customer_id' => $customer->id,
            'quotation' => UploadedFile::fake()->create('quotation.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $request = PriceRequest::firstOrFail();
        $this->assertSame('waiting_lead', $request->status);
        $this->assertNull($request->assigned_to);
        Notification::assertSentTo($leadTech, PriceRequestCreatedNotification::class);
    }

    public function test_quotation_file_is_optional_when_notes_describe_items(): void
    {
        $sales = $this->userWithRole('sales');
        $customer = $this->makeCustomer();

        $this->actingAs($sales)->post(route('sales.price-requests.store'), [
            'customer_id' => $customer->id,
            'notes' => 'Butuh harga 8 kamera CCTV dan 1 NVR.',
        ])->assertRedirect();

        $request = PriceRequest::firstOrFail();
        $this->assertNull($request->quotation_path);
        $this->assertSame('Butuh harga 8 kamera CCTV dan 1 NVR.', $request->notes);
    }

    public function test_price_request_requires_a_file_or_notes(): void
    {
        $sales = $this->userWithRole('sales');
        $customer = $this->makeCustomer();

        $this->actingAs($sales)->post(route('sales.price-requests.store'), [
            'customer_id' => $customer->id,
        ])->assertSessionHasErrors('notes');

        $this->assertSame(0, PriceRequest::count());
    }

    public function test_price_form_has_customer_quotation_and_notes(): void
    {
        $sales = $this->userWithRole('sales');

        $html = $this->actingAs($sales)->get(route('sales.price-requests.create'))
            ->assertOk()->getContent();

        $this->assertStringContainsString('name="customer_id"', $html);
        $this->assertStringContainsString('name="quotation"', $html);
        $this->assertStringContainsString('name="notes"', $html);
        // Bukan form Engineer: tidak ada lead/tipe/lokasi.
        $this->assertStringNotContainsString('name="lead_id"', $html);
        $this->assertStringNotContainsString('name="request_type"', $html);
    }

    public function test_sales_only_sees_own_price_requests_in_hub(): void
    {
        $mine = $this->userWithRole('sales');
        $other = $this->userWithRole('sales');
        $mineCustomer = $this->makeCustomer('PT Punyaku');
        $otherCustomer = $this->makeCustomer('PT Oranglain');
        $this->makePriceRequest($mine, ['customer_id' => $mineCustomer->id]);
        $this->makePriceRequest($other, ['customer_id' => $otherCustomer->id]);

        $html = $this->actingAs($mine)->get(route('sales.requests.index', ['tab' => 'price']))
            ->assertOk()->getContent();

        $this->assertStringContainsString('PT Punyaku', $html);
        $this->assertStringNotContainsString('PT Oranglain', $html);
    }

    public function test_management_sees_all_price_requests(): void
    {
        $mgmt = $this->userWithRole('management');
        $sales = $this->userWithRole('sales');
        $this->makePriceRequest($sales, ['customer_id' => $this->makeCustomer('PT Management Lihat')->id]);

        $html = $this->actingAs($mgmt)->get(route('sales.requests.index', ['tab' => 'price']))
            ->assertOk()->getContent();

        $this->assertStringContainsString('PT Management Lihat', $html);
    }

    public function test_technician_takes_and_replies_with_file(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $request = $this->makePriceRequest($sales);

        $this->actingAs($leadTech)
            ->post(route('sales.price-requests.take', $request))
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('in_progress', $request->status);
        $this->assertSame($leadTech->id, $request->assigned_to);

        $this->actingAs($leadTech)->post(route('sales.price-requests.reply.store', $request), [
            'reply' => UploadedFile::fake()->create('harga-instalasi.xlsx', 90, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            'reply_notes' => 'Harga sudah termasuk ongkir.',
        ])->assertRedirect();

        $request->refresh();
        $this->assertSame('waiting_sales_review', $request->status);
        $this->assertNotNull($request->reply_path);
        $this->assertNull($request->completed_at);
        $this->assertSame(1, $request->replies()->firstOrFail()->version);
        Storage::disk('private')->assertExists($request->reply_path);

        Notification::assertSentTo($sales, PriceRequestCompletedNotification::class);
    }

    public function test_technician_can_reject_request(): void
    {
        Notification::fake();
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $request = $this->makePriceRequest($sales);

        $this->actingAs($leadTech)
            ->post(route('sales.price-requests.reject', $request))
            ->assertRedirect();

        $this->assertSame('rejected', $request->fresh()->status);
    }

    public function test_sales_cannot_take_or_reply(): void
    {
        $sales = $this->userWithRole('sales');
        $request = $this->makePriceRequest($sales);

        $this->actingAs($sales)->post(route('sales.price-requests.take', $request))->assertForbidden();
        $this->actingAs($sales)->post(route('sales.price-requests.reject', $request))->assertForbidden();
    }

    public function test_other_sales_cannot_view_foreign_price_request(): void
    {
        $sales = $this->userWithRole('sales');
        $other = $this->userWithRole('sales');
        $request = $this->makePriceRequest($sales);

        $this->actingAs($other)
            ->get(route('sales.price-requests.show', $request))
            ->assertForbidden();
    }

    public function test_quotation_download_is_authorized(): void
    {
        Storage::fake('private');
        $sales = $this->userWithRole('sales');
        $other = $this->userWithRole('sales');
        $request = $this->makePriceRequest($sales);
        Storage::disk('private')->put($request->quotation_path, 'pdf-bytes');

        $this->actingAs($sales)
            ->get(route('sales.price-requests.quotation', $request))
            ->assertOk();

        $this->actingAs($other)
            ->get(route('sales.price-requests.quotation', $request))
            ->assertForbidden();
    }

    public function test_calculation_version_download_is_scoped_to_its_price_request(): void
    {
        Storage::fake('private');
        $sales = $this->userWithRole('sales');
        $otherSales = $this->userWithRole('sales');
        $request = $this->makePriceRequest($sales, ['status' => 'waiting_sales_review']);
        $reply = PriceRequestReply::create([
            'price_request_id' => $request->id,
            'uploaded_by' => $this->userWithRole('lead-technician')->id,
            'version' => 1,
            'file_path' => 'price-requests/'.$request->id.'/replies/v1_calculation.pdf',
            'notes' => 'Initial calculation',
        ]);
        Storage::disk('private')->put($reply->file_path, 'pdf-bytes');

        $this->actingAs($sales)
            ->get(route('sales.price-requests.replies.download', [$request, $reply]))
            ->assertOk();

        $this->actingAs($otherSales)
            ->get(route('sales.price-requests.replies.download', [$request, $reply]))
            ->assertForbidden();

        $otherRequest = $this->makePriceRequest($otherSales);
        $this->actingAs($sales)
            ->get(route('sales.price-requests.replies.download', [$otherRequest, $reply]))
            ->assertForbidden();
    }

    public function test_teknisi_inbox_lists_both_request_systems(): void
    {
        $leadTech = $this->userWithRole('lead-technician');
        $sales = $this->userWithRole('sales');
        $price = $this->makePriceRequest($sales, ['customer_id' => $this->makeCustomer('PT Inbox Harga')->id]);

        $lead = Lead::create([
            'customer_id' => $this->makeCustomer('PT Inbox Engineer')->id,
            'assigned_to' => $sales->id,
            'status' => 'warm',
        ]);
        TechnicalRequest::create([
            'lead_id' => $lead->id,
            'requested_by' => $sales->id,
            'request_type' => 'survey',
            'title' => 'Survey Inbox',
            'status' => 'waiting_lead',
        ]);

        $this->actingAs($leadTech)
            ->get(route('teknisi.work.index', ['tab' => 'incoming', 'type' => 'price']))
            ->assertOk()
            ->assertSee('PT Inbox Harga')
            ->assertDontSee('Survey Inbox');

        $this->actingAs($leadTech)
            ->get(route('teknisi.work.index', ['tab' => 'incoming', 'type' => 'request']))
            ->assertOk()
            ->assertSee('Survey Inbox')
            ->assertDontSee('PT Inbox Harga');
    }

    public function test_teknisi_inbox_is_forbidden_for_sales(): void
    {
        $sales = $this->userWithRole('sales');

        $this->actingAs($sales)->get(route('teknisi.work.index'))->assertForbidden();
    }

    public function test_technician_menu_shows_work_board(): void
    {
        $leadTech = $this->userWithRole('lead-technician');
        $sales = $this->userWithRole('sales');
        $request = $this->makePriceRequest($sales);

        $html = $this->actingAs($leadTech)
            ->get(route('teknisi.work.index', ['tab' => 'incoming', 'type' => 'price']))
            ->assertOk()->getContent();

        $this->assertStringContainsString(route('teknisi.work.index'), $html);
        $this->assertStringContainsString(__('Work'), $html);
        $this->assertStringContainsString(e($sales->name), $html);
        $this->assertStringNotContainsString(__('New Installation Price'), $html);
        $this->assertStringNotContainsString(route('sales.price-requests.create'), $html);
    }

    public function test_technician_can_create_price_request_with_same_form(): void
    {
        Storage::fake('private');
        Notification::fake();

        $tech = $this->userWithRole('technician');
        $leadTech = $this->userWithRole('lead-technician');
        $customer = $this->makeCustomer('PT Dibuat Teknisi');

        // Form sama persis seperti sales: customer + quotation + notes.
        $html = $this->actingAs($tech)->get(route('sales.price-requests.create'))
            ->assertOk()->getContent();
        $this->assertStringContainsString('name="customer_id"', $html);
        $this->assertStringContainsString('name="quotation"', $html);
        $this->assertStringContainsString('name="notes"', $html);

        $this->actingAs($tech)->post(route('sales.price-requests.store'), [
            'customer_id' => $customer->id,
            'notes' => 'Mohon hitung dari sisi teknisi.',
            'quotation' => UploadedFile::fake()->create('quotation-teknisi.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $request = PriceRequest::firstOrFail();
        $this->assertSame($customer->id, $request->customer_id);
        $this->assertSame($tech->id, $request->requested_by);
        $this->assertSame('waiting_lead', $request->status);
        Storage::disk('private')->assertExists($request->quotation_path);

        Notification::assertSentTo($leadTech, PriceRequestCreatedNotification::class);

        // Detail bisa dibuka teknisi pembuat (terhubung satu tabel).
        $detailHtml = $this->actingAs($tech)->get(route('sales.price-requests.show', $request))
            ->assertOk()->getContent();
        $this->assertStringContainsString(__('Request details'), $detailHtml);
        $this->assertStringContainsString(__('Discussion'), $detailHtml);
        $this->assertStringContainsString(e($tech->name), $detailHtml);
        $this->assertStringContainsString(strtoupper(substr($tech->name, 0, 1)), $detailHtml);
        $this->assertStringContainsString(__('No engineering reply has been submitted yet.'), $detailHtml);
    }

    public function test_lead_reviews_and_assigns_technician(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $tech = $this->userWithRole('technician');
        $request = $this->makePriceRequest($sales);

        // Lead menerima request.
        $this->actingAs($leadTech)
            ->post(route('sales.price-requests.review', $request), ['decision' => 'accepted'])
            ->assertRedirect();
        $this->assertSame('accepted', $request->fresh()->status);

        // Review ulang dari status accepted ditolak.
        $this->actingAs($leadTech)
            ->post(route('sales.price-requests.review', $request), ['decision' => 'accepted'])
            ->assertStatus(422);

        // Lead mengatur siapa teknisi penghandle.
        $this->actingAs($leadTech)
            ->post(route('sales.price-requests.assign', $request), ['technician_id' => $tech->id])
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('assigned', $request->status);
        $this->assertSame($tech->id, $request->assigned_to);

        // Teknisi yang di-assign membalas; Sales masih perlu menyetujui hasil.
        $this->actingAs($tech)->post(route('sales.price-requests.reply.store', $request), [
            'reply' => UploadedFile::fake()->create('harga-final.pdf', 90, 'application/pdf'),
            'reply_notes' => 'Sudah dihitung.',
        ])->assertRedirect();

        $this->assertSame('waiting_sales_review', $request->fresh()->status);
        Notification::assertSentTo($sales, PriceRequestCompletedNotification::class);
    }

    public function test_sales_can_request_revisions_and_accept_a_versioned_reply(): void
    {
        Storage::fake('private');
        Notification::fake();

        $sales = $this->userWithRole('sales');
        $amir = $this->pricingEngineer();
        $request = $this->makePriceRequest($sales, [
            'assigned_to' => $amir->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($amir)->post(route('sales.price-requests.reply.store', $request), [
            'reply' => UploadedFile::fake()->create('calculation-v1.pdf', 90, 'application/pdf'),
            'reply_notes' => 'Initial calculation',
        ])->assertRedirect();

        $request->refresh();
        $firstReply = $request->replies()->firstOrFail();
        $this->assertSame('waiting_sales_review', $request->status);
        $this->assertSame(1, $firstReply->version);
        Storage::disk('private')->assertExists($firstReply->file_path);

        $this->actingAs($sales)->post(route('sales.price-requests.revision', $request), [
            'reason' => 'Please revise the installation cost for the customer.',
        ])->assertRedirect();

        $this->assertSame('revision', $request->fresh()->status);
        $this->assertDatabaseHas('price_request_comments', [
            'price_request_id' => $request->id,
            'user_id' => $sales->id,
            'body' => 'Please revise the installation cost for the customer.',
            'type' => 'message',
        ]);
        Notification::assertSentTo($amir, PriceRequestReviewedNotification::class);

        $this->actingAs($amir)->post(route('sales.price-requests.reply.store', $request), [
            'reply' => UploadedFile::fake()->create('calculation-v2.pdf', 95, 'application/pdf'),
            'reply_notes' => 'Revised calculation',
        ])->assertRedirect();

        $request->refresh();
        $this->assertSame('waiting_sales_review', $request->status);
        $this->assertSame([1, 2], $request->replies()->pluck('version')->all());
        $secondReply = $request->replies()->where('version', 2)->firstOrFail();
        Storage::disk('private')->assertExists($firstReply->file_path);
        Storage::disk('private')->assertExists($secondReply->file_path);

        $this->actingAs($sales)->post(route('sales.price-requests.accept', $request))->assertRedirect();

        $request->refresh();
        $this->assertSame('completed', $request->status);
        $this->assertSame($sales->id, $request->replies()->where('version', 2)->value('accepted_by'));
        $this->assertNotNull($request->replies()->where('version', 2)->value('accepted_at'));
        $this->assertNotNull($request->completed_at);
    }

    public function test_only_the_assigned_pricing_engineer_can_upload_a_reply(): void
    {
        Storage::fake('private');
        $sales = $this->userWithRole('sales');
        $amir = $this->pricingEngineer();
        $otherTechnician = $this->userWithRole('technician');
        $request = $this->makePriceRequest($sales, [
            'assigned_to' => $amir->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($otherTechnician)
            ->get(route('sales.price-requests.show', $request))
            ->assertForbidden();

        $this->actingAs($otherTechnician)->post(route('sales.price-requests.reply.store', $request), [
            'reply' => UploadedFile::fake()->create('unauthorized.pdf', 20, 'application/pdf'),
        ])->assertForbidden();

        $this->assertSame(0, $request->replies()->count());
    }

    public function test_price_request_chat_notifies_the_other_participant(): void
    {
        Notification::fake();
        $sales = $this->userWithRole('sales');
        $amir = $this->pricingEngineer();
        $request = $this->makePriceRequest($sales, [
            'assigned_to' => $amir->id,
            'status' => 'in_progress',
        ]);

        Livewire::actingAs($sales)
            ->test(\App\Livewire\PriceRequestChat::class, ['priceRequest' => $request])
            ->set('body', 'Can you review the camera count?')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('body', '');

        $this->assertDatabaseHas('price_request_comments', [
            'price_request_id' => $request->id,
            'user_id' => $sales->id,
            'body' => 'Can you review the camera count?',
            'type' => 'message',
        ]);
        Notification::assertSentTo($amir, PriceRequestCommentNotification::class);

        Livewire::actingAs($amir)
            ->test(\App\Livewire\PriceRequestChat::class, ['priceRequest' => $request])
            ->set('body', 'I have uploaded the initial calculation.')
            ->call('send')
            ->assertHasNoErrors();

        Notification::assertSentTo($sales, PriceRequestCommentNotification::class);
    }

    public function test_sales_can_chat_after_accepting_the_final_price(): void
    {
        $sales = $this->userWithRole('sales');
        $amir = $this->pricingEngineer();
        $request = $this->makePriceRequest($sales, [
            'assigned_to' => $amir->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // Harga final tetap boleh diobrolkan (mis. ucapan terima kasih).
        $this->assertTrue(\Illuminate\Support\Facades\Gate::forUser($sales)->allows('comment', $request));
        $this->assertTrue(\Illuminate\Support\Facades\Gate::forUser($amir)->allows('comment', $request));

        Livewire::actingAs($sales)
            ->test(\App\Livewire\PriceRequestChat::class, ['priceRequest' => $request])
            ->set('body', 'Terima kasih, harga sudah oke.')
            ->call('send')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('price_request_comments', [
            'price_request_id' => $request->id,
            'user_id' => $sales->id,
            'body' => 'Terima kasih, harga sudah oke.',
            'type' => 'message',
        ]);
    }

    public function test_chat_stays_closed_for_rejected_and_cancelled_price_requests(): void
    {
        $sales = $this->userWithRole('sales');

        foreach (['rejected', 'cancelled'] as $status) {
            $request = $this->makePriceRequest($sales, ['status' => $status]);

            $this->assertFalse(
                \Illuminate\Support\Facades\Gate::forUser($sales)->allows('comment', $request),
                'Chat seharusnya ditutup untuk status '.$status
            );
        }
    }

    public function test_cancelled_price_request_shows_closed_discussion_note(): void
    {
        $sales = $this->userWithRole('sales');
        $request = $this->makePriceRequest($sales, ['status' => 'cancelled']);

        $this->actingAs($sales)
            ->get(route('sales.price-requests.show', $request))
            ->assertOk()
            ->assertSee(__('Discussion closed'))
            ->assertDontSee('id="price-request-chat-body"', false);
    }

    public function test_price_request_chat_rejects_invalid_comment_lengths(): void
    {
        $sales = $this->userWithRole('sales');
        $request = $this->makePriceRequest($sales);

        Livewire::actingAs($sales)
            ->test(\App\Livewire\PriceRequestChat::class, ['priceRequest' => $request])
            ->set('body', '')
            ->call('send')
            ->assertHasErrors(['body' => 'required']);

        Livewire::actingAs($sales)
            ->test(\App\Livewire\PriceRequestChat::class, ['priceRequest' => $request])
            ->set('body', str_repeat('x', 2001))
            ->call('send')
            ->assertHasErrors(['body' => 'max']);
    }

    public function test_price_request_comment_notification_is_presented_in_the_bell(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $request = $this->makePriceRequest($sales, ['assigned_to' => $leadTech->id]);
        $comment = PriceRequestComment::create([
            'price_request_id' => $request->id,
            'user_id' => $sales->id,
            'body' => 'Please confirm the revised price.',
            'type' => PriceRequestComment::TYPE_MESSAGE,
        ]);

        $leadTech->notify(new PriceRequestCommentNotification($request, $comment));
        $items = collect(\App\Http\Controllers\NotificationController::itemsFor($leadTech))->keyBy('type');

        $this->assertArrayHasKey('price_request_comment', $items);
        $this->assertSame(__('Price Request'), $items['price_request_comment']['app']);
        $this->assertSame(__('New message in Price Request'), $items['price_request_comment']['title']);
        $this->assertStringContainsString($sales->name, $items['price_request_comment']['body']);
        $this->assertSame(route('teknisi.price-requests.show', $request, false), $items['price_request_comment']['url']);
    }

    public function test_assign_requires_technician_role(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $request = $this->makePriceRequest($sales, ['status' => 'accepted']);

        $this->actingAs($leadTech)
            ->post(route('sales.price-requests.assign', $request), ['technician_id' => $sales->id])
            ->assertStatus(422);

        $this->assertSame('accepted', $request->fresh()->status);
    }

    public function test_teknisi_price_tab_has_no_new_request_entry(): void
    {
        $leadTech = $this->userWithRole('lead-technician');

        $html = $this->actingAs($leadTech)->get(route('teknisi.work.index', ['tab' => 'incoming', 'type' => 'price']))
            ->assertOk()->getContent();

        // Work hanya papan monitoring; pembuatan request harga ada di alurnya sendiri.
        $this->assertStringNotContainsString(route('sales.price-requests.create'), $html);
        $this->assertStringNotContainsString(__('New Installation Price'), $html);
    }

    public function test_notification_center_renders_price_request_cards(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $request = $this->makePriceRequest($sales, ['customer_id' => $this->makeCustomer('PT Kartu Notif')->id]);

        $leadTech->notify(new PriceRequestCreatedNotification($request));

        $items = collect(\App\Http\Controllers\NotificationController::itemsFor($leadTech))->keyBy('type');

        $this->assertArrayHasKey('price_request_created', $items);
        $this->assertSame(__('Price Request'), $items['price_request_created']['app']);
        $this->assertSame(__('New price request'), $items['price_request_created']['title']);
        $this->assertSame('PT Kartu Notif', $items['price_request_created']['body']);
        $this->assertSame(route('teknisi.price-requests.show', $request, false), $items['price_request_created']['url']);
    }

    public function test_created_notification_opens_teknisi_request_sales_for_lead_technician(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $request = $this->makePriceRequest($sales);

        $leadTech->notify(new PriceRequestCreatedNotification($request));
        $items = collect(\App\Http\Controllers\NotificationController::itemsFor($leadTech))->keyBy('type');

        $this->assertSame(
            route('teknisi.price-requests.show', $request, false),
            $items['price_request_created']['url']
        );
    }

    public function test_reply_notification_opens_sales_view_for_requester(): void
    {
        $sales = $this->userWithRole('sales');
        $request = $this->makePriceRequest($sales);

        $sales->notify(new PriceRequestCompletedNotification($request));
        $items = collect(\App\Http\Controllers\NotificationController::itemsFor($sales))->keyBy('type');

        $this->assertSame(
            route('sales.price-requests.show', $request, false),
            $items['price_request_completed']['url']
        );
    }

    public function test_teknisi_detail_route_renders_with_teknisi_menu(): void
    {
        $sales = $this->userWithRole('sales');
        $leadTech = $this->userWithRole('lead-technician');
        $request = $this->makePriceRequest($sales);

        $html = $this->actingAs($leadTech)
            ->get(route('teknisi.price-requests.show', $request))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(route('teknisi.work.index'), $html);
        $this->assertStringContainsString('aria-current="page"', $html);
    }

    public function test_creator_is_not_notified_about_own_price_request(): void
    {
        Storage::fake('private');
        Notification::fake();

        $admin = $this->userWithRole('super-admin');
        $admin->assignRole('lead-technician');
        $otherTech = $this->userWithRole('lead-technician');
        $customer = $this->makeCustomer();

        $this->actingAs($admin)->post(route('sales.price-requests.store'), [
            'customer_id' => $customer->id,
            'quotation' => UploadedFile::fake()->create('quotation.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        Notification::assertNotSentTo($admin, PriceRequestCreatedNotification::class);
        Notification::assertSentTo($otherTech, PriceRequestCreatedNotification::class);
    }

    public function test_responder_is_not_notified_for_own_action_on_price_request(): void
    {
        Storage::fake('private');
        Notification::fake();

        $admin = $this->userWithRole('super-admin');
        $request = $this->makePriceRequest($admin);

        $this->actingAs($admin)
            ->post(route('sales.price-requests.take', $request))
            ->assertRedirect();

        Notification::assertNotSentTo($admin, \App\Notifications\PriceRequestReviewedNotification::class);

        $this->actingAs($admin)->post(route('sales.price-requests.reply.store', $request), [
            'reply' => UploadedFile::fake()->create('harga.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        Notification::assertNotSentTo($admin, PriceRequestCompletedNotification::class);
    }

    public function test_price_request_chat_renders_enter_hint_and_preserves_line_breaks(): void
    {
        $sales = $this->userWithRole('sales');
        $request = $this->makePriceRequest($sales);

        $html = $this->actingAs($sales)
            ->get(route('sales.price-requests.show', $request))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(__('Enter to send, Shift+Enter for a new line'), $html);
        $this->assertStringContainsString('x-on:keydown.enter', $html);
        $this->assertStringContainsString('resize-none', $html);

        PriceRequestComment::create([
            'price_request_id' => $request->id,
            'user_id' => $sales->id,
            'body' => "Baris pertama\nBaris kedua",
            'type' => PriceRequestComment::TYPE_MESSAGE,
        ]);

        $html = $this->actingAs($sales)
            ->get(route('sales.price-requests.show', $request))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString("Baris pertama\nBaris kedua", $html);
        $this->assertStringContainsString('whitespace-pre-wrap', $html);
    }
}
