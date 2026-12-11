<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_transfer_dashboard_is_the_home_page(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Transfer overview')
            ->assertSee('Create a transfer')
            ->assertDontSee('Let\'s get started');
    }
}
