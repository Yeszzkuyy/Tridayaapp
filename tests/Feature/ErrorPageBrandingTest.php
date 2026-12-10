<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorPageBrandingTest extends TestCase
{
    public function test_server_error_page_is_branded_and_readable(): void
    {
        $html = view('errors.500')->render();

        $this->assertStringContainsString(__('Something went wrong'), $html);
        $this->assertStringContainsString(__('Back to Login'), $html);
        $this->assertStringContainsString('images/logo/Logo3dylight.png', $html);
        $this->assertStringContainsString('aurora', $html);
    }

    public function test_exception_response_uses_branded_500_page_without_leaking_details(): void
    {
        config(['app.debug' => false]);

        Route::get('/__test-server-error', fn () => throw new RuntimeException('detail rahasia internal'));

        $this->get('/__test-server-error')
            ->assertStatus(500)
            ->assertSee(__('Something went wrong'))
            ->assertDontSee('detail rahasia internal');
    }
}
