<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_the_api_root_reports_the_service_status(): void
    {
        $this->getJson('/api')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['name', 'version', 'status']);
    }

    public function test_the_health_endpoint_is_available(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_the_readiness_endpoint_checks_the_database_without_authentication(): void
    {
        $this->getJson('/api/ready')
            ->assertOk()
            ->assertExactJson(['status' => 'ready'])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_readiness_returns_a_generic_error_when_the_database_is_unavailable(): void
    {
        DB::shouldReceive('selectFromWriteConnection')->once()->with('SELECT 1')->andThrow(
            new QueryException('test', 'SELECT 1', [], new PDOException('Database connection refused'))
        );

        $this->getJson('/api/ready')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'unavailable'])
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->getJson('/api')->assertOk()->assertJsonPath('status', 'ok');
    }
}
