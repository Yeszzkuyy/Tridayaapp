<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Halaman utama menampilkan halaman publik untuk guest.
     */
    public function test_the_application_shows_public_homepage_to_guests(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('3DY App');
        $response->assertSee(route('login'), false);
        $response->assertSee(route('privacy.policy'), false);
    }
}
