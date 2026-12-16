<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DevWorkLogService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevWorkLogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function superAdmin(string $locale): User
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');
        $user->preferences = ['locale' => $locale];
        $user->save();

        return $user;
    }

    private function fakeService(): DevWorkLogService
    {
        return new class extends DevWorkLogService
        {
            public function getRecentCommits(int $days = 2): array
            {
                return [[
                    'hash' => 'abc1234',
                    'author' => 'Yeski',
                    'date' => '2026-12-16',
                    'subject' => 'feat(sales/quotation): rapikan ringkasan quotation',
                    'category' => 'Sales Quotation',
                    'summary' => 'Rapikan ringkasan quotation',
                ]];
            }
        };
    }

    public function test_worklog_page_renders_english_labels_and_summary(): void
    {
        $this->app->instance(DevWorkLogService::class, $this->fakeService());

        $response = $this->actingAs($this->superAdmin('en'))->get(route('dev.worklog.index'));

        $response->assertOk()
            ->assertSee('Work Progress Recap')
            ->assertSee('2-Day WhatsApp Recap')
            ->assertSee('Quick Guide:')
            ->assertSee('Copy WhatsApp Message')
            ->assertSee('WhatsApp Message Format (Ready to Send)')
            ->assertSee('Reload from Git')
            ->assertSee('Open WhatsApp Directly')
            ->assertSee('Customize Additional Notes (Optional)')
            ->assertSee('Detected Git Commits')
            ->assertSee('By:')
            ->assertSee('Obstacles & Notes:')
            ->assertSee('Default: No technical obstacles blocking progress')
            ->assertSee('Default: Continue testing module flows and feature maintenance')
            ->assertSee('No git commits in this period.')
            ->assertSee('Hello Sir, here is the work progress recap for the last 2 days')
            ->assertSee('*Completed Work:*')
            ->assertDontSee('Cara Pakai Cepat:')
            ->assertDontSee('Format Pesan WhatsApp (Siap Kirim)')
            ->assertDontSee('Kustomisasi Catatan Tambahan (Opsional)')
            ->assertDontSee('Tidak ada commit git dalam periode ini.')
            ->assertDontSee('Halo Pak, izin menyampaikan rekap progres pekerjaan');
    }

    public function test_worklog_page_renders_indonesian_labels_and_summary(): void
    {
        $this->app->instance(DevWorkLogService::class, $this->fakeService());

        $response = $this->actingAs($this->superAdmin('id'))->get(route('dev.worklog.index'));

        $response->assertOk()
            ->assertSee('Rekap Progres Kerja')
            ->assertSee('WhatsApp 2-Harian')
            ->assertSee('Cara Pakai Cepat:')
            ->assertSee('Salin Pesan WhatsApp')
            ->assertSee('Format Pesan WhatsApp (Siap Kirim)')
            ->assertSee('Muat Ulang dari Git')
            ->assertSee('Buka WhatsApp Langsung')
            ->assertSee('Kustomisasi Catatan Tambahan (Opsional)')
            ->assertSee('Commit Git Terdeteksi')
            ->assertSee('Oleh:')
            ->assertSee('Kendala & Catatan:')
            ->assertSee('Default: Tidak ada kendala teknis yang menghambat')
            ->assertSee('Tidak ada commit git dalam periode ini.')
            ->assertSee('Halo Pak, izin menyampaikan rekap progres pekerjaan 2 hari terakhir')
            ->assertSee('*Pekerjaan Selesai:*')
            ->assertDontSee('Quick Guide:')
            ->assertDontSee('WhatsApp Message Format (Ready to Send)')
            ->assertDontSee('Hello Sir, here is the work progress recap');
    }

    public function test_generate_endpoint_follows_locale_and_keeps_custom_fields(): void
    {
        $this->app->instance(DevWorkLogService::class, $this->fakeService());

        $enResponse = $this->actingAs($this->superAdmin('en'))
            ->postJson(route('dev.worklog.generate'), [
                'days' => 3,
                'kendala' => 'Server lambat',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('commits.0.hash', 'abc1234');

        $enSummary = (string) $enResponse->json('summary');
        $this->assertStringContainsString('Hello Sir, here is the work progress recap for the last 3 days (Yeski & Raafi):', $enSummary);
        $this->assertStringContainsString('Server lambat', $enSummary);
        $this->assertStringContainsString('*Obstacles & Notes:*', $enSummary);

        $idResponse = $this->actingAs($this->superAdmin('id'))
            ->postJson(route('dev.worklog.generate'), ['days' => 2])
            ->assertOk();

        $idSummary = (string) $idResponse->json('summary');
        $this->assertStringContainsString('Halo Pak, izin menyampaikan rekap progres pekerjaan 2 hari terakhir (Yeski & Raafi) ya:', $idSummary);
        $this->assertStringContainsString('*Kendala & Catatan:*', $idSummary);
        $this->assertStringContainsString('Tidak ada kendala teknis yang menghambat', $idSummary);
    }

    public function test_worklog_service_defaults_and_parser_follow_locale(): void
    {
        $service = $this->fakeService();

        app()->setLocale('en');
        $enParsed = $service->parseCommitSubject('perbaiki ringkasan laporan');
        $this->assertSame('System Feature', $enParsed['category']);
        $this->assertSame('Perbaiki ringkasan laporan', $enParsed['summary']);

        $enSummary = $service->generateWhatsAppSummary(2);
        $this->assertStringContainsString('*Completed Work:*', $enSummary);
        $this->assertStringContainsString('(Screenshot / evidence is attached directly in this chat, Sir)', $enSummary);
        $this->assertStringContainsString('*Obstacles & Notes:*', $enSummary);
        $this->assertStringContainsString('Continue testing related module flows and monitor system stability', $enSummary);

        app()->setLocale('id');
        $idParsed = $service->parseCommitSubject('perbaiki ringkasan laporan');
        $this->assertSame('Fitur Sistem', $idParsed['category']);
        $this->assertSame('Perbaiki ringkasan laporan', $idParsed['summary']);

        $idSummary = $service->generateWhatsAppSummary(2);
        $this->assertStringContainsString('*Pekerjaan Selesai:*', $idSummary);
        $this->assertStringContainsString('(Screenshot / bukti hasil terlampir langsung di chat ini, Pak)', $idSummary);
        $this->assertStringContainsString('*Kendala & Catatan:*', $idSummary);
        $this->assertStringContainsString('Lanjut pengujian alur modul terkait dan monitoring kestabilan sistem', $idSummary);
    }
}
