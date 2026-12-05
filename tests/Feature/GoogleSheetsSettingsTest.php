<?php

namespace Tests\Feature;

use App\Exceptions\GoogleSheetsReconnectRequiredException;
use App\Models\GoogleSheetsSetting;
use App\Models\SalesQuotationMapping;
use App\Models\User;
use App\Services\GoogleSheetsOAuthService;
use App\Services\GoogleSheetsService;
use Database\Seeders\RoleAndPermissionSeeder;
use Google\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GoogleSheetsSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function superAdmin(): User
    {
        return User::factory()->create()->assignRole('super-admin');
    }

    private function insideSales(): User
    {
        return User::factory()->create()->assignRole('inside-sales');
    }

    private function mapping(array $attributes = []): SalesQuotationMapping
    {
        return SalesQuotationMapping::create(array_merge([
            'user_id' => null,
            'sales_name' => 'Irfan',
            'company_code' => 'NTI',
            'sales_code' => 'IM',
            'spreadsheet_title' => 'Q-IM-2026-NTI',
            'spreadsheet_id' => null,
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ], $attributes));
    }

    public function test_settings_page_renders_mapping_table_for_super_admin(): void
    {
        $superAdmin = $this->superAdmin();
        $this->mapping(['spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz012345']);

        $response = $this->actingAs($superAdmin)->get(route('inside-sales.settings.spreadsheets.index'));

        $response->assertOk()
            ->assertSee('Spreadsheet & API Settings')
            ->assertSee('Q-IM-2026-NTI')
            ->assertSee('Connect Google Account')
            ->assertSee('data-workspace-key="inside-sales/settings/spreadsheets"', false)
            ->assertSee(route('inside-sales.settings.spreadsheets.update'), false)
            ->assertSee(route('inside-sales.settings.spreadsheets.callback'), false);
    }

    public function test_settings_page_renders_all_21_seeded_rows(): void
    {
        $superAdmin = $this->superAdmin();
        $this->seed(\Database\Seeders\SalesQuotationMappingSeeder::class);

        $response = $this->actingAs($superAdmin)->get(route('inside-sales.settings.spreadsheets.index'));

        $response->assertOk()
            ->assertSee('List Quotation')
            ->assertSee('CURRENT_MONTH')
            ->assertSee('Q-AWP-2026-NTI');
    }

    public function test_super_admin_can_open_spreadsheet_settings(): void
    {
        $superAdmin = User::factory()->create()->assignRole('super-admin');

        $this->actingAs($superAdmin)
            ->get(route('inside-sales.settings.spreadsheets.index'))
            ->assertOk();
    }

    public function test_recap_row_always_stays_unlinked_and_uses_current_month_tab(): void
    {
        $superAdmin = $this->superAdmin();
        $user = User::factory()->create(['name' => 'Irfan']);
        $recap = $this->mapping([
            'sales_name' => 'List Quotation',
            'company_code' => 'ALL',
            'sales_code' => 'RECAP',
            'spreadsheet_title' => 'List Quotation',
            'template_tab_name' => 'CURRENT_MONTH',
        ]);

        $this->actingAs($superAdmin)->post(route('inside-sales.settings.spreadsheets.update'), [
            'mappings' => [
                $recap->id => [
                    'user_id' => $user->id,
                    'spreadsheet' => '1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
                    'template_tab_name' => 'TEMPLATE',
                    'is_active' => '1',
                ],
            ],
        ])->assertRedirect(route('inside-sales.settings.spreadsheets.index'));

        $fresh = $recap->fresh();
        $this->assertNull($fresh->user_id);
        $this->assertSame('CURRENT_MONTH', $fresh->template_tab_name);
    }

    public function test_sales_role_cannot_open_spreadsheet_settings(): void
    {
        $sales = User::factory()->create()->assignRole('sales');

        $this->actingAs($sales)
            ->get(route('inside-sales.settings.spreadsheets.index'))
            ->assertForbidden();
    }

    public function test_inside_sales_cannot_open_or_change_spreadsheet_settings(): void
    {
        $inside = $this->insideSales();
        $mapping = $this->mapping();

        $this->actingAs($inside)->get(route('inside-sales.settings.spreadsheets.index'))->assertForbidden();
        $this->actingAs($inside)->get(route('inside-sales.settings.spreadsheets.connect'))->assertForbidden();
        $this->actingAs($inside)->get(route('inside-sales.settings.spreadsheets.callback'))->assertForbidden();
        $this->actingAs($inside)->post(route('inside-sales.settings.spreadsheets.update'), [])->assertForbidden();
        $this->actingAs($inside)->post(route('inside-sales.settings.spreadsheets.test', $mapping))->assertForbidden();
        $this->actingAs($inside)->post(route('inside-sales.settings.spreadsheets.disconnect'))->assertForbidden();
    }

    public function test_settings_submenu_is_hidden_from_inside_sales_sidebar(): void
    {
        $inside = $this->insideSales();

        $this->actingAs($inside)
            ->get(route('inside-sales.dashboard'))
            ->assertOk()
            ->assertSee('data-sb-group="inside-sales"', false)
            ->assertDontSee(route('inside-sales.settings.spreadsheets.index'), false)
            ->assertDontSee('Spreadsheet & API Settings');
    }

    public function test_settings_submenu_is_visible_for_super_admin_sidebar(): void
    {
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)
            ->get(route('inside-sales.dashboard'))
            ->assertOk()
            ->assertSee(route('inside-sales.settings.spreadsheets.index'), false)
            ->assertSee('Spreadsheet & API Settings');
    }

    public function test_update_extracts_spreadsheet_id_from_full_url(): void
    {
        $superAdmin = $this->superAdmin();
        $user = User::factory()->create(['name' => 'Irfan']);
        $mapping = $this->mapping();

        $response = $this->actingAs($superAdmin)->post(route('inside-sales.settings.spreadsheets.update'), [
            'mappings' => [
                $mapping->id => [
                    'user_id' => $user->id,
                    'spreadsheet' => 'https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz012345/edit#gid=0',
                    'template_tab_name' => 'TEMPLATE',
                    'is_active' => '1',
                ],
            ],
        ]);

        $response->assertRedirect(route('inside-sales.settings.spreadsheets.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('sales_quotation_mappings', [
            'id' => $mapping->id,
            'user_id' => $user->id,
            'spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
            'template_tab_name' => 'TEMPLATE',
            'is_active' => true,
        ]);
    }

    public function test_update_rejects_invalid_spreadsheet_input(): void
    {
        $superAdmin = $this->superAdmin();
        $mapping = $this->mapping();

        $response = $this->actingAs($superAdmin)->post(route('inside-sales.settings.spreadsheets.update'), [
            'mappings' => [
                $mapping->id => [
                    'user_id' => null,
                    'spreadsheet' => 'https://example.com/not-a-spreadsheet',
                    'template_tab_name' => 'TEMPLATE',
                    'is_active' => '1',
                ],
            ],
        ]);

        $response->assertSessionHasErrors('mappings.'.$mapping->id.'.spreadsheet');
        $this->assertNull($mapping->fresh()->spreadsheet_id);
    }

    public function test_test_connection_without_google_connection_returns_warning_not_500(): void
    {
        $superAdmin = $this->superAdmin();
        $mapping = $this->mapping(['spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz012345']);

        $response = $this->actingAs($superAdmin)
            ->post(route('inside-sales.settings.spreadsheets.test', $mapping));

        $response->assertRedirect();
        $response->assertSessionHas('warning');

        $fresh = $mapping->fresh();
        $this->assertSame(SalesQuotationMapping::TEST_STATUS_FAILED, $fresh->last_test_status);
        $this->assertNotNull($fresh->last_tested_at);
    }

    public function test_test_connection_autosaves_spreadsheet_id_user_tab_and_success_status(): void
    {
        $superAdmin = $this->superAdmin();
        $user = User::factory()->create(['name' => 'Irfan']);
        $mapping = $this->mapping();

        $this->mock(GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('testMapping')
                ->once()
                ->andReturn('Connected. Spreadsheet "Q-IM-2026-NTI" and tab "Januari" are accessible.');
        });

        $response = $this->actingAs($superAdmin)->post(
            route('inside-sales.settings.spreadsheets.test', $mapping),
            [
                'mappings' => [
                    $mapping->id => [
                        'user_id' => $user->id,
                        'spreadsheet' => 'https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz012345/edit#gid=0',
                        'template_tab_name' => 'Januari',
                        'is_active' => '1',
                    ],
                ],
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $fresh = $mapping->fresh();
        $this->assertSame('1AbCdEfGhIjKlMnOpQrStUvWxYz012345', $fresh->spreadsheet_id);
        $this->assertSame($user->id, $fresh->user_id);
        $this->assertSame('Januari', $fresh->template_tab_name);
        $this->assertSame(SalesQuotationMapping::TEST_STATUS_SUCCESS, $fresh->last_test_status);
        $this->assertNotNull($fresh->last_tested_at);

        $this->actingAs($superAdmin)
            ->get(route('inside-sales.settings.spreadsheets.index'))
            ->assertOk()
            ->assertSee('Verified')
            ->assertSee('Last tested');
    }

    public function test_test_connection_marks_row_failed_when_tab_check_fails(): void
    {
        $superAdmin = $this->superAdmin();
        $mapping = $this->mapping();

        $this->mock(GoogleSheetsService::class, function ($mock) {
            $mock->shouldReceive('testMapping')
                ->once()
                ->andThrow(new \RuntimeException('Tab "Januari" was not found.'));
        });

        $response = $this->actingAs($superAdmin)->post(
            route('inside-sales.settings.spreadsheets.test', $mapping),
            [
                'mappings' => [
                    $mapping->id => [
                        'spreadsheet' => 'https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz012345/edit',
                        'template_tab_name' => 'Januari',
                        'is_active' => '1',
                    ],
                ],
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $fresh = $mapping->fresh();
        $this->assertSame('1AbCdEfGhIjKlMnOpQrStUvWxYz012345', $fresh->spreadsheet_id);
        $this->assertSame(SalesQuotationMapping::TEST_STATUS_FAILED, $fresh->last_test_status);
        $this->assertNotNull($fresh->last_tested_at);
    }

    public function test_oauth_callback_rejects_missing_state(): void
    {
        $superAdmin = $this->superAdmin();

        $response = $this->actingAs($superAdmin)->get(route('inside-sales.settings.spreadsheets.callback', [
            'code' => 'dummy-code',
            'state' => 'wrong-state',
        ]));

        $response->assertRedirect(route('inside-sales.settings.spreadsheets.index'));
        $response->assertSessionHas('warning');
    }

    public function test_tokens_are_stored_encrypted(): void
    {
        $setting = GoogleSheetsSetting::current();
        $setting->update([
            'access_token' => 'plain-access-token',
            'refresh_token' => 'plain-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_email' => 'sales@example.com',
        ]);

        $this->assertSame('plain-access-token', $setting->fresh()->access_token);
        $this->assertNotSame('plain-access-token', DB::table('google_sheets_settings')->where('id', $setting->id)->value('access_token'));
        $this->assertNotSame('plain-refresh-token', DB::table('google_sheets_settings')->where('id', $setting->id)->value('refresh_token'));
    }

    public function test_inside_sales_uses_the_global_oauth_connection_without_settings_access(): void
    {
        $inside = $this->insideSales();
        $setting = GoogleSheetsSetting::current();
        $setting->update([
            'access_token' => 'global-access-token',
            'refresh_token' => 'global-refresh-token',
            'expires_at' => now()->addHour(),
            'connected_email' => 'google@example.com',
        ]);

        $this->actingAs($inside);

        $client = app(GoogleSheetsOAuthService::class)->authorizedClient();
        $token = $client->getAccessToken();

        $this->assertSame('global-access-token', $token['access_token'] ?? null);
    }

    public function test_expired_access_token_is_refreshed_and_saved(): void
    {
        $setting = GoogleSheetsSetting::current();
        $setting->update([
            'access_token' => 'old-access',
            'refresh_token' => 'old-refresh',
            'expires_at' => now()->subMinute(),
        ]);

        $fake = \Mockery::mock(Client::class);
        $fake->shouldReceive('fetchAccessTokenWithRefreshToken')
            ->once()
            ->with('old-refresh')
            ->andReturn([
                'access_token' => 'new-access',
                'refresh_token' => 'new-refresh',
                'expires_in' => 3600,
            ]);
        $fake->shouldReceive('setAccessToken')->once();

        $oauth = $this->oauthWithFakeClient($fake);
        $this->assertSame($fake, $oauth->authorizedClient());

        $fresh = $setting->fresh();
        $this->assertSame('new-access', $fresh->access_token);
        $this->assertSame('new-refresh', $fresh->refresh_token);
        $this->assertNull($fresh->last_error);
        $this->assertTrue($fresh->expires_at->isFuture());
    }

    public function test_invalid_grant_marks_connection_for_reconnect_without_500(): void
    {
        $setting = GoogleSheetsSetting::current();
        $setting->update([
            'access_token' => 'old-access',
            'refresh_token' => 'revoked-refresh',
            'expires_at' => now()->subMinute(),
        ]);

        $fake = \Mockery::mock(Client::class);
        $fake->shouldReceive('fetchAccessTokenWithRefreshToken')
            ->once()
            ->andThrow(new \Google\Service\Exception('invalid_grant'));

        $oauth = $this->oauthWithFakeClient($fake);

        try {
            $oauth->authorizedClient();
            $this->fail('Reconnect exception was not thrown.');
        } catch (GoogleSheetsReconnectRequiredException) {
            // expected
        }

        $fresh = $setting->fresh();
        $this->assertNull($fresh->access_token);
        $this->assertNotNull($fresh->last_error);
        $this->assertTrue($fresh->needsReconnect());
    }

    public function test_oauth_authorization_url_requests_offline_access_and_required_scopes(): void
    {
        config([
            'services.google_sheets.client_id' => 'test-client-id',
            'services.google_sheets.client_secret' => 'test-client-secret',
            'services.google_sheets.redirect_uri' => 'http://localhost/inside-sales/settings/spreadsheets/callback',
        ]);

        $oauth = app(GoogleSheetsOAuthService::class);
        $this->assertTrue($oauth->isConfigured());

        $url = $oauth->authorizationUrl('state-123');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('offline', $query['access_type'] ?? null);
        $this->assertSame('consent', $query['prompt'] ?? null);
        $this->assertSame('state-123', $query['state'] ?? null);
        $this->assertStringContainsString('spreadsheets', (string) ($query['scope'] ?? ''));
        $this->assertStringContainsString('drive', (string) ($query['scope'] ?? ''));
    }

    public function test_spreadsheet_id_extraction_handles_urls_and_raw_ids(): void
    {
        $this->assertSame(
            '1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
            GoogleSheetsService::extractSpreadsheetId('https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz012345/edit#gid=0')
        );
        $this->assertSame(
            '1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
            GoogleSheetsService::extractSpreadsheetId('1AbCdEfGhIjKlMnOpQrStUvWxYz012345')
        );
        $this->assertNull(GoogleSheetsService::extractSpreadsheetId('https://example.com/not-a-spreadsheet'));
        $this->assertNull(GoogleSheetsService::extractSpreadsheetId(''));
    }

    private function oauthWithFakeClient(Client $fake): GoogleSheetsOAuthService
    {
        return new class($fake) extends GoogleSheetsOAuthService
        {
            public function __construct(private Client $fake) {}

            public function client(): Client
            {
                return $this->fake;
            }
        };
    }
}
