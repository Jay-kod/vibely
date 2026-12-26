<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_the_application_uses_the_vibely_svg_favicon(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('rel="icon" type="image/svg+xml"', false)
            ->assertSee('favicon.svg', false);
    }
}
