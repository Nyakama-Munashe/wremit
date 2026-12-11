<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    public function test_returns_ok_when_the_database_is_reachable(): void
    {
        $this->get('/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_returns_503_when_the_database_is_unavailable(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new PDOException('database unavailable'));

        $this->get('/health')
            ->assertServiceUnavailable()
            ->assertExactJson([
                'status' => 'error',
                'message' => 'Database is unavailable.',
            ]);
    }
}
