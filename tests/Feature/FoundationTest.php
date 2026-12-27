<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_page_loads_with_security_headers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Featured Sheikhs')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_unknown_address_shows_our_404_page(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('This page wandered off-catalog')
            ->assertSee('css/main.css')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_every_error_page_renders(): void
    {
        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $this->assertStringContainsString((string) $code, view("errors.$code")->render());
        }
    }
}
