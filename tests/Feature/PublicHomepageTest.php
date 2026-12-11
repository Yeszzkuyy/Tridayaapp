<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicHomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_public_homepage_with_legal_links(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('3DY App');
        $response->assertSee(route('login'), false);
        $response->assertSee(route('privacy.policy'), false);
        $response->assertSee(route('terms.service'), false);
    }

    public function test_authenticated_user_is_redirected_to_dashboard(): void
    {
        $user = $this->makeUserWithRole();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_login_page_links_privacy_policy_and_terms(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee(route('privacy.policy'), false);
        $response->assertSee(route('terms.service'), false);
    }

    public function test_privacy_policy_discloses_google_data_and_contact(): void
    {
        $response = $this->get(route('privacy.policy'));

        $response->assertOk();
        $response->assertSee('Google');
        $response->assertSee('Limited Use');
        $response->assertSee('yehezkielmayogi.ptnti@gmail.com');
    }

    public function test_terms_page_is_available(): void
    {
        $response = $this->get(route('terms.service'));

        $response->assertOk();
        $response->assertSee('Syarat');
        $response->assertSee('Kebijakan Privasi');
    }
}
